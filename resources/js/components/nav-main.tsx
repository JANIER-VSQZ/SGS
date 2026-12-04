import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export function NavMain({
    items,
    label = 'Platform',
    fullPage = false,
    collapsibleIcon: CollapsibleIcon,
}: {
    items: NavItem[];
    label?: string;
    fullPage?: boolean;
    collapsibleIcon?: LucideIcon;
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const { isMobile, state, setOpen } = useSidebar();
    const [expanded, setExpanded] = useState<boolean | null>(null);
    const iconOnly = !isMobile && state === 'collapsed';
    const hasCurrentItem = items.some((item) => isCurrentUrl(item.href));

    const menu = (
        <SidebarMenu>
            {items.map((item) => {
                const current = isCurrentUrl(item.href);

                return (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton
                            asChild
                            isActive={current}
                            tooltip={{ children: item.title }}
                        >
                            {fullPage ? (
                                <a href={toUrl(item.href)}>
                                    {item.icon && <item.icon />}
                                    <span>{item.title}</span>
                                </a>
                            ) : (
                                <Link
                                    href={item.href}
                                    prefetch
                                    aria-current={current ? 'page' : undefined}
                                >
                                    {item.icon && <item.icon />}
                                    <span>{item.title}</span>
                                </Link>
                            )}
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                );
            })}
        </SidebarMenu>
    );

    return (
        <SidebarGroup className="px-2 py-0">
            {CollapsibleIcon ? (
                <Collapsible
                    open={!iconOnly && (expanded ?? hasCurrentItem)}
                    onOpenChange={(open) => {
                        setExpanded(open);

                        if (open && iconOnly) {
                            setOpen(true);
                        }
                    }}
                >
                    <CollapsibleTrigger asChild>
                        <SidebarMenuButton
                            aria-label={label}
                            className="group/nav-trigger"
                            isActive={hasCurrentItem}
                            tooltip={label}
                        >
                            <CollapsibleIcon aria-hidden="true" />
                            <span className="truncate group-data-[collapsible=icon]:hidden">
                                {label}
                            </span>
                            <ChevronRight
                                aria-hidden="true"
                                className="ml-auto transition-transform group-data-[collapsible=icon]:hidden group-data-[state=open]/nav-trigger:rotate-90"
                            />
                        </SidebarMenuButton>
                    </CollapsibleTrigger>
                    <CollapsibleContent className="mt-1 ml-3 border-l border-sidebar-border pl-2">
                        {menu}
                    </CollapsibleContent>
                </Collapsible>
            ) : (
                <>
                    <SidebarGroupLabel>{label}</SidebarGroupLabel>
                    {menu}
                </>
            )}
        </SidebarGroup>
    );
}
