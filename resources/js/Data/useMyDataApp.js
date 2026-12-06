/*
 * File: resources/js/Data/useMyDataApp.js
 * Versione componente: 1.1.0
 * Aggiornamento: 2026-12-04
 * Provenienza: Legacy/3/MyFramework/1.1.4/Data/useMyDataApp.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Wrapper composable Vue per MyDataApp.
 * Dipendenze: vue, ./MyDataApp.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/**
 * File: resources/js/Data/useMyDataApp.js
 * Versione storica: 1.0.0
 * Data: 2026-06-02
 * Scopo: Wrapper composable Vue per MyDataApp.
 */

import { computed } from 'vue'
import { MyDataApp } from './MyDataApp.js'


export function useMyDataApp(config = null) {


    if (config) {

        MyDataApp.init({
            appName:
                config.appName || 'MyApp',

            userKey:
                config.user?.email ||
                config.user?.id ||
                'guest',

            items:
                config.items || {},
        })
    }

    return {
        getContext: MyDataApp.getContext.bind(MyDataApp),
        use: MyDataApp.use.bind(MyDataApp),
        get: MyDataApp.get.bind(MyDataApp),
        set: MyDataApp.set.bind(MyDataApp),
        reset: MyDataApp.reset.bind(MyDataApp),
        remove: MyDataApp.remove.bind(MyDataApp),
        resetOnLogin: MyDataApp.resetOnLogin.bind(MyDataApp),
        resetOnLogout: MyDataApp.resetOnLogout.bind(MyDataApp),
        clearUser: MyDataApp.clearUser.bind(MyDataApp),
    }
}