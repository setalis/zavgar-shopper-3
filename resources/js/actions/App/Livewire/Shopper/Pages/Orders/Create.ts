import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \App\Livewire\Shopper\Pages\Orders\Create::__invoke
 * @see app/Livewire/Shopper/Pages/Orders/Create.php:7
 * @route '/cpanel/orders/create'
 */
const Create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Create.url(options),
    method: 'get',
})

Create.definition = {
    methods: ["get","head"],
    url: '/cpanel/orders/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Livewire\Shopper\Pages\Orders\Create::__invoke
 * @see app/Livewire/Shopper/Pages/Orders/Create.php:7
 * @route '/cpanel/orders/create'
 */
Create.url = (options?: RouteQueryOptions) => {
    return Create.definition.url + queryParams(options)
}

/**
* @see \App\Livewire\Shopper\Pages\Orders\Create::__invoke
 * @see app/Livewire/Shopper/Pages/Orders/Create.php:7
 * @route '/cpanel/orders/create'
 */
Create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Create.url(options),
    method: 'get',
})
/**
* @see \App\Livewire\Shopper\Pages\Orders\Create::__invoke
 * @see app/Livewire/Shopper/Pages/Orders/Create.php:7
 * @route '/cpanel/orders/create'
 */
Create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Create.url(options),
    method: 'head',
})

    /**
* @see \App\Livewire\Shopper\Pages\Orders\Create::__invoke
 * @see app/Livewire/Shopper/Pages/Orders/Create.php:7
 * @route '/cpanel/orders/create'
 */
    const CreateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: Create.url(options),
        method: 'get',
    })

            /**
* @see \App\Livewire\Shopper\Pages\Orders\Create::__invoke
 * @see app/Livewire/Shopper/Pages/Orders/Create.php:7
 * @route '/cpanel/orders/create'
 */
        CreateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: Create.url(options),
            method: 'get',
        })
            /**
* @see \App\Livewire\Shopper\Pages\Orders\Create::__invoke
 * @see app/Livewire/Shopper/Pages/Orders/Create.php:7
 * @route '/cpanel/orders/create'
 */
        CreateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: Create.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    Create.form = CreateForm
export default Create