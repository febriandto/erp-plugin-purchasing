<?php

namespace Plugins\purchasing;

use App\Core\MenuManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class Plugin extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/migrations');

        if (app()->runningInConsole()) return;

        $this->loadViewsFrom(__DIR__ . '/resources/views', 'purchasing');

        Route::middleware(['web', 'auth'])->group(__DIR__ . '/routes.php');

        // ─── EVENT LISTENERS ──────────────────────────────────────────────────
        //
        // Di sinilah Purchasing mendaftarkan "telinga"-nya ke event dari
        // plugin lain. Pola ini disebut loose coupling:
        //
        //   - Purchasing tidak import class Accounting secara langsung
        //   - class_exists() memastikan listener hanya aktif jika Accounting
        //     plugin ter-install. Kalau Accounting tidak ada, baris ini
        //     di-skip dan tidak ada error sama sekali.
        //
        // Cara baca: "Kalau class event InvoiceCreated milik Accounting ada,
        // daftarkan MarkPoAsInvoiced sebagai listener-nya."

        if (class_exists(\Plugins\accounting\Events\InvoiceCreated::class)) {
            Event::listen(
                \Plugins\accounting\Events\InvoiceCreated::class,
                \Plugins\purchasing\Listeners\MarkPoAsInvoiced::class
            );
        }

        if (class_exists(\Plugins\accounting\Events\InvoicePaid::class)) {
            Event::listen(
                \Plugins\accounting\Events\InvoicePaid::class,
                \Plugins\purchasing\Listeners\MarkPoAsPaid::class
            );
        }

        // ─────────────────────────────────────────────────────────────────────

        $this->app->booted(function () {
            app()->make(MenuManager::class)->add([
                'title'      => 'Purchasing',
                'url'        => route('purchasing.orders.index'),
                'icon'       => 'ti ti-basket',
                'order'      => 60,
                'active'     => 'purchasing*',
                'permission' => 'purchasing.view',
                'children'   => [
                    [
                        'title'      => 'Purchase Orders',
                        'icon'       => 'ti ti-file-invoice',
                        'active'     => 'purchasing/orders*',
                        'permission' => 'purchasing.view',
                        'children'   => [
                            ['title' => 'All Orders',    'url' => route('purchasing.orders.index'),  'active' => 'purchasing/orders'],
                            ['title' => 'Buat PO',       'url' => route('purchasing.orders.create'), 'active' => 'purchasing/orders/create', 'permission' => 'purchasing.manage'],
                        ],
                    ],
                    [
                        'title'      => 'Vendors',
                        'icon'       => 'ti ti-building-store',
                        'active'     => 'purchasing/vendors*',
                        'permission' => 'purchasing.view',
                        'children'   => [
                            ['title' => 'All Vendors',   'url' => route('purchasing.vendors.index'),  'active' => 'purchasing/vendors'],
                            ['title' => 'Tambah Vendor', 'url' => route('purchasing.vendors.create'), 'active' => 'purchasing/vendors/create', 'permission' => 'purchasing.manage'],
                        ],
                    ],
                ],
            ]);
        });
    }
}
