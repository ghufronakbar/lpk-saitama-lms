import type { LucideIcon, LucideProps } from 'lucide-react';
import {
    Activity,
    BookOpen,
    CalendarDays,
    Circle,
    ClipboardCheck,
    FileCheck2,
    FileText,
    Gauge,
    Globe,
    GraduationCap,
    Layers,
    LayoutGrid,
    Library,
    Link2,
    MessageCircle,
    MessagesSquare,
    Mic,
    PenLine,
    Plane,
    Route,
    ScrollText,
    Settings2,
    ShieldAlert,
    Smartphone,
    UserCog,
    Users,
    Wallet,
} from 'lucide-react';

/**
 * Icons referenced by name in config/lms.php. Listed explicitly so the
 * bundle only ships the icons the sidebar uses.
 */
const icons: Record<string, LucideIcon> = {
    Activity,
    BookOpen,
    CalendarDays,
    ClipboardCheck,
    FileCheck2,
    FileText,
    Gauge,
    Globe,
    GraduationCap,
    Layers,
    LayoutGrid,
    Library,
    Link2,
    MessageCircle,
    MessagesSquare,
    Mic,
    PenLine,
    Plane,
    Route,
    ScrollText,
    Settings2,
    ShieldAlert,
    Smartphone,
    UserCog,
    Users,
    Wallet,
};

export function moduleIcon(name: string): LucideIcon {
    return icons[name] ?? Circle;
}

export function ModuleIcon({ name, ...props }: { name: string } & LucideProps) {
    const Icon = moduleIcon(name);

    return <Icon {...props} />;
}
