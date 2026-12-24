<?php

declare(strict_types=1);

namespace App\Providers;

use App\Import\Sources\NormalizedCsvSource;
use App\Import\Sources\XlsxSource;
use App\Listeners\DrainQueueAfterResponse;
use App\Listeners\MergeGuestWishlist;
use App\Listeners\NotifyQueuedProductImports;
use App\Livewire\Shopper\Pages\Attribute\Browse as AttributeBrowse;
use App\Livewire\Shopper\Pages\Category\Index as CategoryIndex;
use App\Livewire\Shopper\Pages\Product\Attributes as ProductAttributes;
use App\Livewire\Shopper\Pages\Product\Index as ProductIndex;
use App\Livewire\Shopper\SlideOvers\AddProduct;
use App\Livewire\Shopper\SlideOvers\AddVariant;
use App\Livewire\Shopper\SlideOvers\AttributeValues;
use App\Livewire\Shopper\SlideOvers\ChooseProductAttributes;
use App\Livewire\Shopper\SlideOvers\GenerateVariants;
use App\Livewire\Shopper\SlideOvers\ImportAttributesXlsx;
use App\Livewire\Shopper\SlideOvers\ImportXlsx;
use App\Livewire\Shopper\SlideOvers\UpdateVariant;
use App\Sidebar\HomepageBannersSidebar;
use App\Sidebar\ProductImportSidebar;
use App\Sidebar\ProductSections\BundleSection;
use App\Sidebar\ProductSections\InventorySection as BundleAwareInventorySection;
use App\Storefront\Discounts\RegisteredCustomersEligibilityRule;
use App\Storefront\Stock\BundleAwareStockReserver;
use App\Support\StorefrontLocale;
use Carbon\CarbonImmutable;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Asset;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Container\Container;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use ReflectionProperty;
use Shopper\Cart\Discounts\DiscountEligibilityManager;
use Shopper\Core\Contracts\StockReserver;
use Shopper\Core\Enum\DiscountEligibility;
use Shopper\Core\Events\Products\ProductImportCompleted;
use Shopper\Core\Import\ImportManager;
use Shopper\Core\Models\AttributeValue;
use Shopper\Navigation\Product\Sections\InventorySection;
use Shopper\Sidebar\SidebarBuilder;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Shopper binds its product edit routes to this config value, so it must be replaced before routes load.
        config([
            'shopper.components.product.pages.product-index' => ProductIndex::class,
            'shopper.components.product.pages.product-attributes' => ProductAttributes::class,
            'shopper.components.product.pages.attribute-index' => AttributeBrowse::class,
            'shopper.components.category.pages.category-index' => CategoryIndex::class,
        ]);

        // The component alias contains a dot, so config() would nest it into an array.
        $components = config('shopper.components.product.components', []);
        unset($components['slide-overs']);
        $components['slide-overs.add-product'] = AddProduct::class;

        config([
            'shopper.components.product.components' => $components,
        ]);

        $sections = config('shopper.components.product.sections', []);
        $sections[InventorySection::class] = false;
        $sections[BundleAwareInventorySection::class] = true;
        $sections[BundleSection::class] = true;

        config([
            'shopper.components.product.sections' => $sections,
        ]);

        $this->registerDiscountEligibilityRules();

        $this->app->extend(
            StockReserver::class,
            fn (StockReserver $reserver): StockReserver => new BundleAwareStockReserver($reserver),
        );
    }

    /**
     * The manager keeps registration order for the form options, so the rule is placed right after "Everyone".
     */
    protected function registerDiscountEligibilityRules(): void
    {
        $this->app->extend(
            DiscountEligibilityManager::class,
            function (DiscountEligibilityManager $manager): DiscountEligibilityManager {
                $orderedManager = new DiscountEligibilityManager;
                $registeredRule = new RegisteredCustomersEligibilityRule;

                foreach ($manager->all() as $key => $rule) {
                    $orderedManager->register($rule);

                    if ($key === DiscountEligibility::Everyone->value) {
                        $orderedManager->register($registeredRule);
                    }
                }

                if ($orderedManager->for($registeredRule->key()) === null) {
                    $orderedManager->register($registeredRule);
                }

                return $orderedManager;
            },
        );
    }

    public function boot(): void
    {
        AttributeValue::creating(function (AttributeValue $value): void {
            $value->position ??= 1 + (int) AttributeValue::query()->where('attribute_id', $value->attribute_id)->max('position');
        });

        $this->registerProductVariantOptions();
        $this->bustPublishedFilamentAssetCache();
        $this->registerProductExcelImport();
        $this->registerShopperSidebar();
        $this->configureDefaults();
        StorefrontLocale::applyUrlDefaults();
        URL::formatPathUsing(
            fn (string $path, mixed $route = null): string => StorefrontLocale::prefixPath($path, $route),
        );
        $this->app['events']->listen(Login::class, MergeGuestWishlist::class);
        $this->app['events']->listen(JobQueued::class, DrainQueueAfterResponse::class);
    }

    protected function registerProductExcelImport(): void
    {
        $manager = $this->app->make(ImportManager::class);
        $manager->extend(
            'csv',
            fn (Container $app): NormalizedCsvSource => $app->make(NormalizedCsvSource::class),
        );
        $manager->extend(
            'xlsx',
            fn (Container $app): XlsxSource => $app->make(XlsxSource::class),
        );

        Livewire::component('shopper-slide-overs.import-xlsx', ImportXlsx::class);
        Livewire::component('shopper-slide-overs.attribute-values', AttributeValues::class);
        Livewire::component('shopper-slide-overs.import-attributes-xlsx', ImportAttributesXlsx::class);

        $this->app['events']->listen(ProductImportCompleted::class, NotifyQueuedProductImports::class);
    }

    /**
     * Filament asset URLs keep the package version, so a republished file is served from the browser cache.
     */
    protected function bustPublishedFilamentAssetCache(): void
    {
        $manager = FilamentAsset::getFacadeRoot();

        foreach (['scripts', 'alpineComponents'] as $propertyName) {
            $property = new ReflectionProperty($manager, $propertyName);
            $groups = $property->getValue($manager);

            foreach ($groups as $package => $assets) {
                foreach ($assets as $index => $asset) {
                    if (! $asset instanceof Asset || ! method_exists($asset, 'getPublicPath') || ! is_file($asset->getPublicPath())) {
                        continue;
                    }

                    $groups[$package][$index] = $this->filamentAssetWithPublishedMtime($asset);
                }
            }

            $property->setValue($manager, $groups);
        }
    }

    protected function filamentAssetWithPublishedMtime(Asset $asset): Asset
    {
        $mtime = filemtime($asset->getPublicPath()) ?: 0;

        if ($asset instanceof Js) {
            $replacement = new class($asset->getId(), $asset->getPath()) extends Js
            {
                public int $publishedMtime = 0;

                public function getVersion(): string
                {
                    return parent::getVersion().'.'.$this->publishedMtime;
                }
            };
            $replacement->publishedMtime = $mtime;
            $replacement->package($asset->getPackage());
            $replacement->loadedOnRequest($asset->isLoadedOnRequest());
            $replacement->async($asset->isAsync());
            $replacement->defer($asset->isDeferred());
            $replacement->module($asset->isModule());
            $replacement->core($asset->isCore());
            $replacement->navigateOnce($asset->isNavigateOnce());

            return $replacement;
        }

        $replacement = new class($asset->getId(), $asset->getPath()) extends AlpineComponent
        {
            public int $publishedMtime = 0;

            public function getVersion(): string
            {
                return parent::getVersion().'.'.$this->publishedMtime;
            }
        };
        $replacement->publishedMtime = $mtime;
        $replacement->package($asset->getPackage());
        $replacement->loadedOnRequest($asset->isLoadedOnRequest());

        return $replacement;
    }

    protected function registerProductVariantOptions(): void
    {
        Livewire::component('shopper-product-attributes', ProductAttributes::class);
        Livewire::component('shopper-slide-overs.add-variant', AddVariant::class);
        Livewire::component('shopper-slide-overs.update-variant', UpdateVariant::class);
        Livewire::component('shopper-slide-overs.generate-variants', GenerateVariants::class);
        Livewire::component('shopper-slide-overs.choose-product-attributes', ChooseProductAttributes::class);
    }

    protected function registerShopperSidebar(): void
    {
        $this->app['events']->listen(SidebarBuilder::class, HomepageBannersSidebar::class);
        $this->app['events']->listen(SidebarBuilder::class, ProductImportSidebar::class);
    }

    protected function configureDefaults(): void
    {
        // Shopper core calls setlocale(LC_ALL, 'uk'), which Windows resolves to "English_United Kingdom.1252".
        // A single-byte ctype treats UTF-8 bytes like 0xA0 as whitespace and corrupts Cyrillic strings.
        setlocale(LC_CTYPE, 'C');

        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
