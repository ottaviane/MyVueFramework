/*
 * File: resources/js/HeroIcons/icons.js
 * Versione componente: 1.0.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/HeroIcons/icons.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: --------------------------------------------------------------------------
 * Dipendenze: @heroicons/vue/24/outline
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/HeroIcons/icons.js
|
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.0.0
|
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Registro centralizzato delle HeroIcons utilizzate dal framework.
|
| Tutti i componenti dell'applicazione devono utilizzare HeroIcon.vue
| anziché importare direttamente @heroicons/vue.
|
| In questo modo sarà possibile cambiare libreria di icone
| modificando esclusivamente questo file.
|--------------------------------------------------------------------------
*/

import {

    BuildingOffice2Icon,

    EnvelopeIcon,

    MagnifyingGlassIcon,

    MapPinIcon,

    PencilSquareIcon,

    PhoneIcon,

    PlusIcon,

    TrashIcon,

    XMarkIcon,

    ChevronRightIcon,
    ChevronDownIcon,
    ChevronLeftIcon,
    ChevronUpIcon,

    EyeIcon,
    EyeSlashIcon,

    DocumentIcon,
    DocumentTextIcon,
    FolderIcon,
    FolderOpenIcon,

    CheckCircleIcon,
    ExclamationTriangleIcon,
    InformationCircleIcon,

    ArrowPathIcon,

    HomeIcon,
    Cog6ToothIcon,

} from '@heroicons/vue/24/outline'

export default {

    building: BuildingOffice2Icon,

    envelope: EnvelopeIcon,

    search: MagnifyingGlassIcon,

    mapPin: MapPinIcon,

    pencil: PencilSquareIcon,

    phone: PhoneIcon,

    plus: PlusIcon,

    trash: TrashIcon,

    close: XMarkIcon,

    chevronRight: ChevronRightIcon,
    chevronLeft: ChevronLeftIcon,
    chevronUp: ChevronUpIcon,
    chevronDown: ChevronDownIcon,

    eye: EyeIcon,
    eyeSlash: EyeSlashIcon,

    document: DocumentIcon,
    documentText: DocumentTextIcon,

    folder: FolderIcon,
    folderOpen: FolderOpenIcon,

    success: CheckCircleIcon,
    warning: ExclamationTriangleIcon,
    info: InformationCircleIcon,

    refresh: ArrowPathIcon,

    home: HomeIcon,
    settings: Cog6ToothIcon,

}