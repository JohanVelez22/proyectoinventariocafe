<?php

namespace App\Services;

use App\Models\Foto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Guarda fotos optimizadas: corrige la orientación de las fotos de celular (EXIF), reduce a máximo
 * 1600 px, quita los metadatos (incluida la ubicación GPS) y genera una miniatura de 400 px.
 * Los archivos quedan en storage/app/private/fotos y solo se sirven a usuarios con sesión.
 */
class FotoService
{
    public const MAX = 1600;

    public const MIN = 400;

    public static function carpetaBase(): string
    {
        return config('ricambio.carpeta_privada', storage_path('app/private'));
    }

    public function guardar(UploadedFile $archivo, Model $modelo, string $etapa = 'general', ?string $descripcion = null): Foto
    {
        $origen = $this->abrir($archivo);
        $relativa = 'fotos/'.now()->format('Y/m').'/'.Str::uuid().'.jpg';
        $destino = self::carpetaBase().'/'.$relativa;
        File::ensureDirectoryExists(dirname($destino));

        [$ancho, $alto] = $this->escribir($origen, $destino, self::MAX, 82);
        $this->escribir($origen, $this->rutaMiniatura($destino), self::MIN, 75);
        imagedestroy($origen);

        return $modelo->fotos()->create([
            'etapa' => array_key_exists($etapa, Foto::ETAPAS) ? $etapa : 'general',
            'ruta' => $relativa,
            'nombre_original' => mb_substr($archivo->getClientOriginalName(), 0, 255),
            'descripcion' => $descripcion,
            'ancho' => $ancho,
            'alto' => $alto,
            'tamano' => filesize($destino),
            'user_id' => auth()->id(),
        ]);
    }

    public function eliminar(Foto $foto): void
    {
        $ruta = self::carpetaBase().'/'.$foto->ruta;
        File::delete([$ruta, $this->rutaMiniatura($ruta)]);
        $foto->delete();
    }

    public function rutaArchivo(Foto $foto, bool $miniatura = false): string
    {
        $ruta = self::carpetaBase().'/'.$foto->ruta;

        return $miniatura && File::exists($this->rutaMiniatura($ruta)) ? $this->rutaMiniatura($ruta) : $ruta;
    }

    private function rutaMiniatura(string $ruta): string
    {
        return preg_replace('/\.jpg$/', '_min.jpg', $ruta);
    }

    /** @return \GdImage */
    private function abrir(UploadedFile $archivo)
    {
        $info = @getimagesize($archivo->getRealPath());
        $img = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($archivo->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($archivo->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($archivo->getRealPath()),
            default => false,
        };
        if (! $img) {
            throw ValidationException::withMessages(['foto' => 'El archivo no es una imagen JPG, PNG o WebP válida.']);
        }

        // Fotos de celular: aplicar la rotación indicada en EXIF
        if (($info[2] ?? null) === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientacion = @exif_read_data($archivo->getRealPath())['Orientation'] ?? 1;
            $img = match ((int) $orientacion) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => $img,
            };
        }

        return $img;
    }

    /** @return array{0:int,1:int} */
    private function escribir($origen, string $destino, int $max, int $calidad): array
    {
        $w = imagesx($origen);
        $h = imagesy($origen);
        $escala = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $escala));
        $nh = max(1, (int) round($h * $escala));

        $lienzo = imagecreatetruecolor($nw, $nh);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255)); // PNG transparente → fondo blanco
        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagejpeg($lienzo, $destino, $calidad);
        imagedestroy($lienzo);

        return [$nw, $nh];
    }
}
