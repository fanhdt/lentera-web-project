import { ICONS } from "@/Utils/helper";

export function getNavItems({ user, isSuperAdmin, route }) {
    if (isSuperAdmin) {
        return [
            {
                label: "Dashboard",
                href: route("super-admin.dashboard"),
                icon: ICONS.home,
            },
            {
                label: "Kelola Lab",
                href: route("super-admin.labs.index"),
                icon: ICONS.lab,
            },
            {
                label: "Pengguna",
                href: route("super-admin.users.index"),
                icon: ICONS.users,
            },
        ];
    }

    const items = [
        { label: "Dashboard", href: route("dashboard"), icon: ICONS.home },
        {
            label: "Booking Lab",
            href: route("bookings.index"),
            icon: ICONS.calendar,
        },
        {
            label: "Booking Saya",
            href: route("bookings.my"),
            icon: ICONS.check,
        },
        {
            label: "Pesanan Saya",
            href: route("orders.my"),
            icon: ICONS.order,
        },
    ];

    const labId = user?.labs?.[0]?.id ?? null;

    if (user?.role === "lab_admin" && labId) {
        items.push(
            {
                label: "Kelola User",
                href: route("lab-admin.users.index", labId),
                icon: ICONS.users,
            },
            {
                label: "Kelola Booking",
                href: route("lab-admin.bookings.index", labId),
                icon: ICONS.clipboard,
            },
            {
                label: "Kelola Layanan",
                href: route("lab-admin.services.index", labId),
                icon: ICONS.cog,
            },
            // ─── MENU BARU DISINI ───
            {
                label: "Kelola Portofolio",
                href: route("lab-admin.portfolios.index", labId),
                icon: ICONS.lab, // Atau gunakan ICONS.image jika ada di helper
            },
            {
                label: "Kelola Pesanan",
                href: route("lab-admin.orders.index", labId),
                icon: ICONS.inbox,
            },
            {
                label: "Scanner RFID",
                href: route("lab-admin.rfid.scan", labId),
                icon: ICONS.scan,
            },
        );
    }

    return items;
}
