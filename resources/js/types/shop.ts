// eslint-disable-next-line @typescript-eslint/triple-slash-reference
/// <reference path="./generated.d.ts" />

import type {
    Address as BaseAddress,
    Brand as BaseBrand,
    Cart as BaseCart,
    CartLine as BaseCartLine,
    Category as BaseCategory,
    Channel,
    Collection as BaseCollection,
    Media,
    Order as BaseOrder,
    OrderItem as BaseOrderItem,
    Product as BaseProduct,
    ProductVariant as BaseProductVariant,
} from '@shopperlabs/shopper-types';

export { isNoDivisionCurrency } from '@/lib/format';
export { AddressType, ProductType } from '@shopperlabs/shopper-types';

export type {
    Channel,
    Country,
    Media,
    OrderStatus,
    PaymentStatus,
    Price,
    ShippingStatus,
} from '@shopperlabs/shopper-types';

type WithNumericId<T> = Omit<T, 'id'> & { id: number };

export type Address = Omit<BaseAddress, 'id' | 'country_id' | 'user_id'> & {
    id: number;
    country_id?: number | null;
    user_id?: number | null;
};

type AddressData = App.DTO.AddressData;
type CountryByZoneData = App.DTO.CountryByZoneData;

type WithStorefrontMedia = {
    thumbnail?: string | null;
    images?: Media[];
};

export type HomepageBannerTint = {
    token: string;
    from: string;
    to: string;
};

export type NewsArticle = WithStorefrontMedia & {
    id: number;
    title: string;
    slug: string;
    summary: string | null;
    description: string | null;
    seo_title: string | null;
    seo_description: string | null;
    published_at: string | null;
};

export type HomepageBanner = {
    id: number;
    size: 'large' | 'medium' | 'small';
    eyebrow: string | null;
    title: string;
    highlight: string | null;
    description: string | null;
    button_text: string | null;
    href: string | null;
    background_type: 'gradient' | 'image';
    gradient: HomepageBannerTint | null;
    overlay_gradient: HomepageBannerTint | null;
    accent_rotation: number;
    accent_shadow: 'none' | 'soft' | 'hero';
    secondary_button: {
        text: string;
        href: string;
        style: 'outline' | 'yellow' | 'navy';
    } | null;
    eyebrow_color: string | null;
    title_color: string | null;
    text_color: string | null;
    background_image: string | null;
    accent_image: string | null;
};

export type Brand = WithNumericId<BaseBrand> &
    WithStorefrontMedia & {
        products_count?: number;
    };

export type Category = WithNumericId<BaseCategory> &
    WithStorefrontMedia & {
        products_count?: number;
    };

export type NavCategoryChild = Pick<BaseCategory, 'id' | 'name' | 'slug'>;

export type NavCategory = Pick<BaseCategory, 'id' | 'name' | 'slug'> & {
    thumbnail?: string | null;
    children?: NavCategoryChild[];
};

export type NavMenuItem = {
    id: number;
    title: string;
    href: string;
    children: NavMenuItem[];
};

export type Collection = BaseCollection &
    WithStorefrontMedia & {
        products_count?: number;
    };

export type ProductVariant = Omit<BaseProductVariant, 'id' | 'product_id'> &
    WithStorefrontMedia & {
        id: number;
        product_id: number;
    };

export type StorefrontPrice = {
    amount: number;
    compare_amount: number | null;
    from: boolean;
};

export type Product = Omit<
    BaseProduct,
    'brand' | 'variants' | 'id' | 'brand_id'
> &
    WithStorefrontMedia & {
        id: number;
        brand_id: number | null;
        brand?: Brand | null;
        variants?: ProductVariant[];
        related_products?: Product[];
        storefront_price?: StorefrontPrice | null;
        storefront_stock?: number;
        storefront_reviews_count?: number;
        storefront_average_rating?: number | null;
        is_bundle?: boolean;
    };

export type BundleComponent = App.DTO.BundleComponentData;
export type BundleComposition = App.DTO.BundleCompositionData;

export type ProductPrice = StorefrontPrice;

export type ProductAttribute = {
    id: number;
    name: string;
    slug: string;
    type: string;
    value: string;
};

export type AttributeFilterValue = {
    key: string;
    label: string;
};

export type AttributeFilter = {
    id: number;
    name: string;
    slug: string;
    type: string;
    values: AttributeFilterValue[];
    expanded: boolean;
};

export type FilterGroup = {
    id: number;
    name: string | null;
    parameters: AttributeFilter[];
};

export type PriceRange = {
    min: number;
    max: number;
};

export type VariantOptions = {
    productOptions: Array<{
        id: number;
        name: string;
        slug: string;
        type: string;
        values: Array<{ id: number; value: string; key?: string | null }>;
    }>;
    variantIndex: Record<string, number>;
    variantMap: Record<
        number,
        {
            id: number;
            values: number[];
            stock: number;
            allow_backorder: boolean;
        }
    >;
    availabilityMatrix: Record<number, Record<number, boolean>>;
    hasStructuredAttributes: boolean;
};

export type CartLine = Omit<BaseCartLine, 'id'> & {
    id: number;
    purchasable: Product | ProductVariant;
    storefront_product?: {
        name: string;
        slug: string | null;
        thumbnail: string | null;
    };
};

export type CartContext = {
    subtotal: number;
    discountTotal: number;
    taxTotal: number;
    shippingTotal: number;
    total: number;
    taxInclusive: boolean;
    lineSubtotals: Record<number, number>;
};

export type Cart = Omit<BaseCart, 'lines'> & {
    lines: CartLine[];
};

export type OrderItem = BaseOrderItem & {
    product: Product | ProductVariant | null;
};

export type Order = Omit<
    BaseOrder,
    'shippingAddress' | 'billingAddress' | 'items'
> & {
    items: OrderItem[];
    shipping_address: Address | null;
    billing_address: Address | null;
};

export type DeliveryOption = {
    service_code: string | number;
    service_name: string;
    carrier_code: string;
    carrier_name: string | null;
    carrier_logo: string | null;
    description: string | null;
    currency: string;
    amount: number;
    estimated_days: string | number | null;
    nova_poshta_type: NovaPoshtaDeliveryType | null;
    price_hidden: boolean;
};

export type NovaPoshtaDeliveryType = 'warehouse' | 'postomat' | 'courier';

export type NovaPoshtaSelection = {
    city_name: string;
    warehouse_name: string;
    street_name: string;
    house: string;
    flat: string;
};

export type ZoneSession = {
    country_code: string;
    country_name: string;
    currency_code: string;
    zone_id: number;
};

export type ShopSharedProps = {
    cart_count: number;
    wishlist_count: number;
    wishlist_ids: number[];
    zone: ZoneSession | null;
    currency: string;
    channels: Channel[];
    available_zones: CountryByZoneData[];
    logo: string | null;
    nav_categories: NavCategory[];
    nav_menu: NavMenuItem[];
    footer_categories: NavCategory[];
};

export type StripePayment = {
    client_secret: string;
    publishable_key: string;
};

export type { AddressData, CountryByZoneData };
