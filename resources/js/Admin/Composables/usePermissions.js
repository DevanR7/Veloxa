import { usePage } from '@inertiajs/vue3';

export function usePermissions() {
    
    // Fungsi untuk mengecek Role
    const hasRole = (name) => {
        const user = usePage().props.auth.user;
        if (!user) return false;
        
        const roles = user.roles || [];
        if (Array.isArray(name)) {
            return name.some(r => roles.includes(r));
        }
        return roles.includes(name);
    };

    // Fungsi untuk mengecek Permission
    const hasPermission = (name) => {
        const user = usePage().props.auth.user;
        if (!user) return false;
        
        const permissions = user.permissions || [];
        if (Array.isArray(name)) {
            return name.some(p => permissions.includes(p));
        }
        return permissions.includes(name);
    };

    return { hasRole, hasPermission };
}