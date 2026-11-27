<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class Toallas extends BaseController
{
    protected string $publicDir;
    protected int $porPagina = 24;

    public function __construct()
    {
        $this->publicDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'Encargos' . DIRECTORY_SEPARATOR . 'Toallas';
    }

    /**
     * Obtiene todos los archivos de toallas ordenados y con metadatos
     */
    private function obtenerTodasLasToallas(): array
    {
        if (!is_dir($this->publicDir)) {
            return [];
        }

        $toallas = [];
        $items = scandir($this->publicDir);
        natcasesort($items);
        $contador = 1;

        $subcarpetas = [];
        $carpetasIgnoradas = ['agotados', 'agotadas', 'pausados', 'pausadas'];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || str_starts_with($item, '_') || str_starts_with($item, '.')) {
                continue;
            }
            if (in_array(strtolower($item), $carpetasIgnoradas, true)) {
                continue;
            }
            $fullPath = $this->publicDir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($fullPath)) {
                $subcarpetas[] = $item;
            }
        }
        natcasesort($subcarpetas);

        // Archivos en la raíz
        foreach ($items as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $filePath = $this->publicDir . DIRECTORY_SEPARATOR . $file;
            $itemToalla = $this->construirItemToalla($file, $filePath, 'General', rawurlencode($file), $contador);
            if ($itemToalla !== null) {
                $toallas[] = $itemToalla;
            }
        }

        // Archivos en subcarpetas (categorías)
        foreach ($subcarpetas as $sub) {
            $subPath = $this->publicDir . DIRECTORY_SEPARATOR . $sub;
            $subFiles = scandir($subPath);
            natcasesort($subFiles);
            foreach ($subFiles as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $filePath = $subPath . DIRECTORY_SEPARATOR . $file;
                $urlRel = rawurlencode($sub) . '/' . rawurlencode($file);
                $itemToalla = $this->construirItemToalla($file, $filePath, $sub, $urlRel, $contador);
                if ($itemToalla !== null) {
                    $toallas[] = $itemToalla;
                }
            }
        }

        // Ordenar por número de modelo para mantener secuencia #001, #002... incluso entre subcarpetas
        usort($toallas, static fn(array $a, array $b): int => $a['id'] <=> $b['id']);

        return $toallas;
    }

    /**
     * Construye el arreglo de metadatos para una imagen de toalla válida.
     */
    private function construirItemToalla(string $file, string $filePath, string $categoria, string $urlRelativa, int &$contador): ?array
    {
        if (!is_file($filePath)) {
            return null;
        }

        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'jfif'];
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            return null;
        }

        // Extraer número del archivo si viene en el nombre (ej: toalla-045.jpeg -> 045)
        if (preg_match('/(\d+)/', $file, $matches)) {
            $numInt = (int) $matches[1];
            $numeroFormateado = str_pad((string) $numInt, 3, '0', STR_PAD_LEFT);
        } else {
            $numInt = $contador;
            $numeroFormateado = str_pad((string) $contador, 3, '0', STR_PAD_LEFT);
        }
        $contador++;

        return [
            'id' => $numInt,
            'numero' => $numeroFormateado,
            'titulo' => 'Modelo #' . $numeroFormateado,
            'archivo' => $file,
            'categoria' => $categoria,
            'url' => base_url('uploads/Encargos/Toallas/' . $urlRelativa),
            'mtime' => filemtime($filePath),
        ];
    }

    /**
     * Vista principal del catálogo de Toallas
     */
    public function index()
    {
        $todas = $this->obtenerTodasLasToallas();
        $totalItems = count($todas);

        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $cat = trim((string) ($this->request->getGet('cat') ?? ''));
        $pagina = max(1, (int) ($this->request->getGet('p') ?? 1));

        $filtradas = $this->filtrarToallas($todas, $q, $cat);
        $totalFiltradas = count($filtradas);

        $totalPaginas = max(1, (int) ceil($totalFiltradas / $this->porPagina));
        if ($pagina > $totalPaginas) {
            $pagina = $totalPaginas;
        }

        $offset = ($pagina - 1) * $this->porPagina;
        $itemsPagina = array_slice($filtradas, $offset, $this->porPagina);

        $categorias = array_values(array_unique(array_column($todas, 'categoria')));

        $data = [
            'toallas' => $itemsPagina,
            'totalToallas' => $totalItems,
            'totalFiltradas' => $totalFiltradas,
            'paginaActual' => $pagina,
            'totalPaginas' => $totalPaginas,
            'porPagina' => $this->porPagina,
            'busqueda' => $q,
            'categoriaActiva' => $cat,
            'categorias' => $categorias,
            'telefonoWa' => '529995441466',
            'titulo' => 'Catálogo de Toallas por Encargo'
        ];

        if ($this->request->getHeaderLine('HX-Request') && !$this->request->getHeaderLine('HX-Boosted')) {
            return view('toallas/_grid', $data);
        }

        return view('toallas/index', $data);
    }

    /**
     * Búsqueda en vivo (HTMX)
     */
    public function buscar()
    {
        $todas = $this->obtenerTodasLasToallas();
        $q = trim((string) ($this->request->getPost('q') ?? $this->request->getGet('q') ?? ''));
        $cat = trim((string) ($this->request->getPost('cat') ?? $this->request->getGet('cat') ?? ''));
        $pagina = max(1, (int) ($this->request->getPost('p') ?? $this->request->getGet('p') ?? 1));

        $filtradas = $this->filtrarToallas($todas, $q, $cat);
        $totalFiltradas = count($filtradas);

        $totalPaginas = max(1, (int) ceil($totalFiltradas / $this->porPagina));
        if ($pagina > $totalPaginas) {
            $pagina = $totalPaginas;
        }

        $offset = ($pagina - 1) * $this->porPagina;
        $itemsPagina = array_slice($filtradas, $offset, $this->porPagina);

        $data = [
            'toallas' => $itemsPagina,
            'totalToallas' => count($todas),
            'totalFiltradas' => $totalFiltradas,
            'paginaActual' => $pagina,
            'totalPaginas' => $totalPaginas,
            'porPagina' => $this->porPagina,
            'busqueda' => $q,
            'categoriaActiva' => $cat,
            'categorias' => array_values(array_unique(array_column($todas, 'categoria'))),
            'telefonoWa' => '529995441466',
            'titulo' => 'Catálogo de Toallas por Encargo'
        ];

        return view('toallas/_grid', $data);
    }

    /**
     * Lógica de filtro por término de búsqueda y categoría
     */
    private function filtrarToallas(array $toallas, string $q, string $cat): array
    {
        $qLimpio = ltrim(trim($q), '#');

        return array_filter($toallas, function ($item) use ($qLimpio, $cat) {
            if (!empty($cat) && strcasecmp($item['categoria'], $cat) !== 0) {
                return false;
            }

            if (!empty($qLimpio)) {
                $numStr = (string) $item['id'];
                $numPad = $item['numero'];
                $titulo = strtolower($item['titulo']);
                $qLower = strtolower($qLimpio);

                $coincideNumero = (strpos($numStr, $qLimpio) !== false) || (strpos($numPad, $qLimpio) !== false);
                $coincideTitulo = (strpos($titulo, $qLower) !== false);

                return $coincideNumero || $coincideTitulo;
            }

            return true;
        });
    }
}
