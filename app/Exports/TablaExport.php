<?php

namespace App\Exports;

use App\Models\Configuracion;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/** Exporta cualquier conjunto de ReporteDatos a .xlsx con encabezado, formatos de número y filtros. */
class TablaExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    private const FILA_ENCABEZADO = 4;

    public function __construct(private array $datos) {}

    public function array(): array
    {
        return array_merge(
            [[Configuracion::valor('empresa_nombre')], [$this->datos['titulo'].(! empty($this->datos['subtitulo']) ? ' — '.$this->datos['subtitulo'] : '')],
                ['Generado el '.now()->format('d/m/Y H:i')]],
            [array_column($this->datos['columnas'], 0)],
            $this->datos['filas'],
        );
    }

    public function title(): string
    {
        return mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', '', $this->datos['titulo']), 0, 31);
    }

    public function columnFormats(): array
    {
        $f = [];
        foreach ($this->datos['columnas'] as $i => [, $tipo]) {
            $letra = Coordinate::stringFromColumnIndex($i + 1);
            $f[$letra] = match ($tipo) {
                'pesos' => '"$" #,##0',
                'decimal' => '#,##0.##',
                'moneda' => '#,##0.0000',
                'numero' => '#,##0',
                default => '@',
            };
        }

        return $f;
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $e) {
            $hoja = $e->sheet->getDelegate();
            $ultima = Coordinate::stringFromColumnIndex(count($this->datos['columnas']));
            $fila = self::FILA_ENCABEZADO;
            $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(13);
            $hoja->getStyle('A2')->getFont()->setBold(true)->setSize(11);
            $hoja->getStyle('A3')->getFont()->setItalic(true)->getColor()->setRGB('73513D');
            $enc = $hoja->getStyle("A{$fila}:{$ultima}{$fila}");
            $enc->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $enc->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('3B271C');
            $hoja->setAutoFilter("A{$fila}:{$ultima}".($fila + count($this->datos['filas'])));
            $hoja->freezePane('A'.($fila + 1));
        }];
    }
}
