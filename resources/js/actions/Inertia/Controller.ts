import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/delivery'
 */
const Controllerc4abd17202751c7c4f1abb730a64b74c = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controllerc4abd17202751c7c4f1abb730a64b74c.url(options),
    method: 'get',
})

Controllerc4abd17202751c7c4f1abb730a64b74c.definition = {
    methods: ["get","head"],
    url: '/delivery',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/delivery'
 */
Controllerc4abd17202751c7c4f1abb730a64b74c.url = (options?: RouteQueryOptions) => {
    return Controllerc4abd17202751c7c4f1abb730a64b74c.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/delivery'
 */
Controllerc4abd17202751c7c4f1abb730a64b74c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controllerc4abd17202751c7c4f1abb730a64b74c.url(options),
    method: 'get',
})
/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/delivery'
 */
Controllerc4abd17202751c7c4f1abb730a64b74c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controllerc4abd17202751c7c4f1abb730a64b74c.url(options),
    method: 'head',
})

    /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/delivery'
 */
    const Controllerc4abd17202751c7c4f1abb730a64b74cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: Controllerc4abd17202751c7c4f1abb730a64b74c.url(options),
        method: 'get',
    })

            /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/delivery'
 */
        Controllerc4abd17202751c7c4f1abb730a64b74cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: Controllerc4abd17202751c7c4f1abb730a64b74c.url(options),
            method: 'get',
        })
            /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/delivery'
 */
        Controllerc4abd17202751c7c4f1abb730a64b74cForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: Controllerc4abd17202751c7c4f1abb730a64b74c.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    Controllerc4abd17202751c7c4f1abb730a64b74c.form = Controllerc4abd17202751c7c4f1abb730a64b74cForm
    /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/opt'
 */
const Controller1466151213de6b94cc9e9d391e2cd988 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller1466151213de6b94cc9e9d391e2cd988.url(options),
    method: 'get',
})

Controller1466151213de6b94cc9e9d391e2cd988.definition = {
    methods: ["get","head"],
    url: '/opt',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/opt'
 */
Controller1466151213de6b94cc9e9d391e2cd988.url = (options?: RouteQueryOptions) => {
    return Controller1466151213de6b94cc9e9d391e2cd988.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/opt'
 */
Controller1466151213de6b94cc9e9d391e2cd988.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller1466151213de6b94cc9e9d391e2cd988.url(options),
    method: 'get',
})
/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/opt'
 */
Controller1466151213de6b94cc9e9d391e2cd988.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controller1466151213de6b94cc9e9d391e2cd988.url(options),
    method: 'head',
})

    /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/opt'
 */
    const Controller1466151213de6b94cc9e9d391e2cd988Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: Controller1466151213de6b94cc9e9d391e2cd988.url(options),
        method: 'get',
    })

            /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/opt'
 */
        Controller1466151213de6b94cc9e9d391e2cd988Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: Controller1466151213de6b94cc9e9d391e2cd988.url(options),
            method: 'get',
        })
            /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/opt'
 */
        Controller1466151213de6b94cc9e9d391e2cd988Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: Controller1466151213de6b94cc9e9d391e2cd988.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    Controller1466151213de6b94cc9e9d391e2cd988.form = Controller1466151213de6b94cc9e9d391e2cd988Form
    /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/dashboard'
 */
const Controller42a740574ecbfbac32f8cc353fc32db9 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller42a740574ecbfbac32f8cc353fc32db9.url(options),
    method: 'get',
})

Controller42a740574ecbfbac32f8cc353fc32db9.definition = {
    methods: ["get","head"],
    url: '/dashboard',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/dashboard'
 */
Controller42a740574ecbfbac32f8cc353fc32db9.url = (options?: RouteQueryOptions) => {
    return Controller42a740574ecbfbac32f8cc353fc32db9.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/dashboard'
 */
Controller42a740574ecbfbac32f8cc353fc32db9.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller42a740574ecbfbac32f8cc353fc32db9.url(options),
    method: 'get',
})
/**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/dashboard'
 */
Controller42a740574ecbfbac32f8cc353fc32db9.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controller42a740574ecbfbac32f8cc353fc32db9.url(options),
    method: 'head',
})

    /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/dashboard'
 */
    const Controller42a740574ecbfbac32f8cc353fc32db9Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: Controller42a740574ecbfbac32f8cc353fc32db9.url(options),
        method: 'get',
    })

            /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/dashboard'
 */
        Controller42a740574ecbfbac32f8cc353fc32db9Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: Controller42a740574ecbfbac32f8cc353fc32db9.url(options),
            method: 'get',
        })
            /**
* @see \Inertia\Controller::__invoke
 * @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
 * @route '/dashboard'
 */
        Controller42a740574ecbfbac32f8cc353fc32db9Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: Controller42a740574ecbfbac32f8cc353fc32db9.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    Controller42a740574ecbfbac32f8cc353fc32db9.form = Controller42a740574ecbfbac32f8cc353fc32db9Form

/**
* Multiple routes resolve to \Inertia\Controller::Controller, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `Controller['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
const Controller = {
    '/delivery': Controllerc4abd17202751c7c4f1abb730a64b74c,
    '/opt': Controller1466151213de6b94cc9e9d391e2cd988,
    '/dashboard': Controller42a740574ecbfbac32f8cc353fc32db9,
}

export default Controller