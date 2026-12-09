import {
    Activity,
    Blocks,
    BookMarked,
    Bolt,
    Boxes,
    Building2,
    Calendar,
    ChartColumn,
    ClipboardCheck,
    ClipboardList,
    Coins,
    Contact,
    Database,
    FileText,
    HardDrive,
    History,
    Inbox,
    Languages,
    LayoutGrid,
    ListChecks,
    Mail,
    MapPin,
    MessageSquare,
    MonitorSmartphone,
    Package,
    PackageCheck,
    Percent,
    Plug,
    Receipt,
    ScanText,
    Settings2,
    ShieldCheck,
    SquareUser,
    FolderTree,
    Tags,
    Truck,
    UserRound,
    Users,
    Wallet,
    Wrench,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

/**
 * Backend (MenuRegistry) ikonu string anahtar olarak gönderir; React burada
 * Lucide bileşenine çözer. Böylece PHP↔JS sınırından bileşen referansı geçmez.
 *
 * Modüllerin de kullanabilmesi için servis işletmesinin sık ikonları baştan
 * tanımlıdır; listede olmayan anahtar ikonsuz çizilir.
 */
export const navigationIcons: Record<string, LucideIcon> = {
    activity: Activity,
    blocks: Blocks,
    bookMarked: BookMarked,
    bolt: Bolt,
    boxes: Boxes,
    calendar: Calendar,
    chart: ChartColumn,
    clipboardCheck: ClipboardCheck,
    clipboardList: ClipboardList,
    contact: Contact,
    fileText: FileText,
    inbox: Inbox,
    layoutGrid: LayoutGrid,
    listChecks: ListChecks,
    mapPin: MapPin,
    message: MessageSquare,
    device: MonitorSmartphone,
    package: Package,
    packageCheck: PackageCheck,
    receipt: Receipt,
    scanText: ScanText,
    shieldCheck: ShieldCheck,
    squareUser: SquareUser,
    folderTree: FolderTree,
    tags: Tags,
    truck: Truck,
    userRound: UserRound,
    users: Users,
    wallet: Wallet,
    monitorSmartphone: MonitorSmartphone,
    wrench: Wrench,
    // Bölüm giriş kartları (Genel Ayarlar, Tanımlamalar, Sistem Araçları).
    settings: Settings2,
    building: Building2,
    mail: Mail,
    plug: Plug,
    database: Database,
    languages: Languages,
    coins: Coins,
    percent: Percent,
    history: History,
    hardDrive: HardDrive,
};

/**
 * String anahtarı veya doğrudan verilen bileşeni Lucide bileşenine çözer.
 */
export function resolveNavIcon(
    icon: string | LucideIcon | null | undefined,
): LucideIcon | null {
    if (!icon) {
        return null;
    }

    if (typeof icon !== 'string') {
        return icon;
    }

    return navigationIcons[icon] ?? null;
}
