<?php

declare(strict_types=1);

use App\Http\Controllers\Shopper\DownloadAttributeImportXlsxTemplateController;
use App\Http\Controllers\Shopper\DownloadProductImportXlsxTemplateController;
use App\Http\Controllers\Shopper\ExportAttributesXlsxController;
use App\Http\Controllers\Shopper\ExportProductsXlsxController;
use App\Livewire\Shopper\Pages\BlacklistedProducts\Index as BlacklistedProductsIndex;
use App\Livewire\Shopper\Pages\CategoryFilters\Edit as CategoryFiltersEdit;
use App\Livewire\Shopper\Pages\HomepageBanners\Edit as HomepageBannerEdit;
use App\Livewire\Shopper\Pages\HomepageBanners\Index as HomepageBannersIndex;
use App\Livewire\Shopper\Pages\MenuItems\Edit as MenuItemEdit;
use App\Livewire\Shopper\Pages\MenuItems\Index as MenuItemsIndex;
use App\Livewire\Shopper\Pages\News\Edit as NewsArticleEdit;
use App\Livewire\Shopper\Pages\News\Index as NewsArticlesIndex;
use App\Livewire\Shopper\Pages\Orders\Create as OrdersCreate;
use App\Livewire\Shopper\Pages\PendingProducts\Index as PendingProductsIndex;
use App\Livewire\Shopper\Pages\Product\Bundle as ProductBundle;
use Illuminate\Support\Facades\Route;

Route::get('/products/import-template.xlsx', DownloadProductImportXlsxTemplateController::class)
    ->name('products.import-xlsx-template');
Route::get('/products/export.xlsx', ExportProductsXlsxController::class)
    ->name('products.export-xlsx');
Route::get('/attributes/export.xlsx', ExportAttributesXlsxController::class)
    ->name('attributes.export-xlsx');
Route::get('/attributes/import-template.xlsx', DownloadAttributeImportXlsxTemplateController::class)
    ->name('attributes.import-xlsx-template');
Route::get('/products/pending', PendingProductsIndex::class)
    ->name('products.pending.index');
Route::get('/products/blacklist', BlacklistedProductsIndex::class)
    ->name('products.blacklist.index');
Route::get('/products/{product}/edit/bundle', ProductBundle::class)
    ->middleware('can:products.edit')
    ->name('products.edit.bundle');

Route::get('/orders/create', OrdersCreate::class)
    ->middleware('can:orders.create')
    ->name('orders.create');

Route::get('/categories/{category}/filters', CategoryFiltersEdit::class)
    ->name('categories.filters');

Route::get('/banners', HomepageBannersIndex::class)
    ->name('banners.index');
Route::get('/banners/create', HomepageBannerEdit::class)
    ->name('banners.create');
Route::get('/banners/{banner}/edit', HomepageBannerEdit::class)
    ->name('banners.edit');

Route::get('/promo-banners', HomepageBannersIndex::class)
    ->name('promo-banners.index');
Route::get('/promo-banners/create', HomepageBannerEdit::class)
    ->name('promo-banners.create');
Route::get('/promo-banners/{banner}/edit', HomepageBannerEdit::class)
    ->name('promo-banners.edit');

Route::get('/menu', MenuItemsIndex::class)
    ->name('menu.index');
Route::get('/menu/create', MenuItemEdit::class)
    ->name('menu.create');
Route::get('/menu/{menuItem}/edit', MenuItemEdit::class)
    ->name('menu.edit');

Route::get('/news', NewsArticlesIndex::class)
    ->name('news.index');
Route::get('/news/create', NewsArticleEdit::class)
    ->name('news.create');
Route::get('/news/{article}/edit', NewsArticleEdit::class)
    ->name('news.edit');
