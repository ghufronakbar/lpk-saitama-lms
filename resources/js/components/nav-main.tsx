import { Link } from '@inertiajs/react';
import { ModuleIcon } from '@/components/lms/module-icon';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavGroup } from '@/types';

/**
 * Sidebar built from config/lms.php (shared as the `navigation` prop),
 * already filtered by role on the server. Modules that are not built yet
 * stay visible with a phase badge so the roadmap is part of the demo.
 */
export function NavMain({ groups }: { groups: NavGroup[] }) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <>
            {groups.map((group) => (
                <SidebarGroup key={group.key} className="px-2 py-1">
                    <SidebarGroupLabel>{group.title}</SidebarGroupLabel>
                    <SidebarMenu>
                        {group.items.map((item) => (
                            <SidebarMenuItem key={item.key}>
                                <SidebarMenuButton
                                    asChild
                                    isActive={isCurrentOrParentUrl(item.href)}
                                    tooltip={{ children: item.title }}
                                    className={
                                        item.status === 'siap'
                                            ? undefined
                                            : 'text-sidebar-foreground/70'
                                    }
                                >
                                    <Link
                                        href={item.href}
                                        prefetch={item.status === 'siap'}
                                    >
                                        <ModuleIcon name={item.icon} />
                                        <span>{item.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                                {item.status !== 'siap' && (
                                    <SidebarMenuBadge className="text-[10px] font-normal text-sidebar-foreground/60">
                                        {item.status === 'segera'
                                            ? 'Segera'
                                            : `F${item.phase}`}
                                    </SidebarMenuBadge>
                                )}
                            </SidebarMenuItem>
                        ))}
                    </SidebarMenu>
                </SidebarGroup>
            ))}
        </>
    );
}
