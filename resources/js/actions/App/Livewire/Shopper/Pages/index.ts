import PendingProducts from './PendingProducts'
import BlacklistedProducts from './BlacklistedProducts'
import Product from './Product'
import Orders from './Orders'
import CategoryFilters from './CategoryFilters'
import HomepageBanners from './HomepageBanners'
import MenuItems from './MenuItems'
import News from './News'
const Pages = {
    PendingProducts: Object.assign(PendingProducts, PendingProducts),
BlacklistedProducts: Object.assign(BlacklistedProducts, BlacklistedProducts),
Product: Object.assign(Product, Product),
Orders: Object.assign(Orders, Orders),
CategoryFilters: Object.assign(CategoryFilters, CategoryFilters),
HomepageBanners: Object.assign(HomepageBanners, HomepageBanners),
MenuItems: Object.assign(MenuItems, MenuItems),
News: Object.assign(News, News),
}

export default Pages