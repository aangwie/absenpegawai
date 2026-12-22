<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminManual;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu Dokumentasi: manual book tiap menu admin beserta korelasinya dengan
 * menu lain. Hanya dapat diakses administrator (middleware role:admin).
 */
class DocumentationController extends Controller
{
    public function index(Request $request): View
    {
        $groups = AdminManual::groups();
        $menus = AdminManual::all();

        // Tentukan menu aktif dari query string; bila kosong atau tidak dikenal,
        // tampilkan menu pertama (Dashboard).
        $activeMenu = AdminManual::find((string) $request->query('menu', '')) ?? $menus[0];

        return view('admin.dokumentasi.index', [
            'menuGroups' => $groups,
            'activeMenu' => $activeMenu,
            'menuIndex' => collect($menus)->keyBy('slug'),
        ]);
    }
}
