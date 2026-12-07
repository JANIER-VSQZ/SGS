import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    Camera,
    ClipboardList,
    FolderGit2,
    LayoutDashboard,
    LayoutGrid,
    LibraryBig,
    Network,
    ScrollText,
    UserCog,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as trabajos } from '@/routes/trabajos';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

const moduleIcons: Record<string, LucideIcon> = {
    CalendarDays,
    Camera,
    LayoutDashboard,
    Network,
    ScrollText,
    UserCog,
    Users,
};

export function AppSidebar() {
    const { modulos, puedeVerTrabajos } = usePage().props;
    const itemsPorGrupo = (grupo: string) =>
        modulos
            .filter((modulo) => modulo.grupo === grupo)
            .map((modulo) => ({
                title:
                    grupo === 'Planificaciones' &&
                    modulo.nombre === 'Planificaciones'
                        ? 'Campañas'
                        : modulo.nombre,
                href: modulo.url,
                icon: modulo.icono ? moduleIcons[modulo.icono] : null,
            }));
    const organigramaItems = itemsPorGrupo('Organigrama');
    const administracionItems = itemsPorGrupo('Administración');
    const catalogosItems = itemsPorGrupo('Catálogos');
    const solicitudesItems: NavItem[] = itemsPorGrupo('Solicitudes');
    if (puedeVerTrabajos) {
        solicitudesItems.push({
            title: 'Trabajos',
            href: trabajos(),
            icon: ClipboardList,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain
                    items={[
                        ...mainNavItems,
                        ...itemsPorGrupo('Planificaciones'),
                    ]}
                />
                {solicitudesItems.length > 0 && (
                    <NavMain items={solicitudesItems} label="Solicitudes" />
                )}
                {organigramaItems.length > 0 && (
                    <NavMain
                        items={organigramaItems}
                        label="Organigrama"
                        fullPage
                    />
                )}
                {administracionItems.length > 0 && (
                    <NavMain
                        items={administracionItems}
                        label="Administración"
                    />
                )}
                {catalogosItems.length > 0 && (
                    <NavMain
                        items={catalogosItems}
                        label="Catálogos"
                        collapsibleIcon={LibraryBig}
                    />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
