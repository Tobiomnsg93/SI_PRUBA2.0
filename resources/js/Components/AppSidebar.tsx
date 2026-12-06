import React from "react";
import { Link, usePage } from "@inertiajs/react";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarSeparator,
} from "@/Components/ui/sidebar";
import {
    LayoutDashboard,
    ClipboardList,
    Building2,
    Package,
    Tags,
    Users,
    RotateCcw,
    FileBarChart,
    CalendarPlus,
    History,
    User as UserIcon,
    LogOut,
    ShieldCheck,
} from "lucide-react";
import { PageProps } from "@/types";

export const adminNavigationItems = [
    { name: "Dashboard", to: "/tu/dashboard", icon: LayoutDashboard },
    { name: "Pengajuan", to: "/tu/pengajuan", icon: ClipboardList },
    { name: "Kalender", to: "/kalender", icon: CalendarPlus },
    { name: "Hasil Survei", to: "/tu/survei", icon: RotateCcw },
    { name: "Ruangan", to: "/tu/ruangan", icon: Building2 },
    { name: "Barang", to: "/tu/barang", icon: Package },
    { name: "Penandatangan", to: "/tu/penandatangan", icon: Tags },
    { name: "Pengguna", to: "/tu/pengguna", icon: Users },
    { name: "Laporan", to: "/tu/laporan", icon: FileBarChart },
];

export const userNavigationItems = [
    { name: "Dashboard", to: "/mahasiswa/dashboard", icon: LayoutDashboard },
    { name: "Kalender", to: "/kalender", icon: CalendarPlus },
    { name: "Katalog", to: "/katalog", icon: Building2 },
    { name: "Ajukan Peminjaman", to: "/peminjaman/create", icon: CalendarPlus },
    { name: "Peminjaman Saya", to: "/peminjaman", icon: History },
    { name: "Survei", to: "/survei", icon: RotateCcw },
    { name: "Profil", to: "/profile", icon: UserIcon },
];

export function AppSidebar() {
    const { url } = usePage();
    const { auth, badges } = usePage<PageProps<{ badges?: Record<string, number> }>>().props;
    const user = auth?.user;
    const isAdmin = user?.role === "tu" || user?.role === "admin";

    const currentNavigation = isAdmin ? adminNavigationItems : userNavigationItems;

    return (
        <Sidebar
            collapsible="none"
            className="sticky top-0 h-screen w-72 shrink-0 border-r bg-white z-30"
        >
            <SidebarHeader className="border-b px-6 py-4">
                <Link href="/home" className="flex items-center justify-between">
                    <span className="text-2xl font-bold font-kaisei tracking-wider text-black">
                        SIPRUBA
                    </span>
                    {isAdmin && (
                        <span className="flex items-center gap-1 rounded bg-black px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                            <ShieldCheck className="h-3 w-3" />
                            TU
                        </span>
                    )}
                </Link>
            </SidebarHeader>

            <SidebarContent className="px-3 py-4">
                <SidebarGroup>
                    <SidebarGroupLabel className="px-3 text-[13px] font-semibold uppercase tracking-wider text-gray-500">
                        {isAdmin ? "Menu Tata Usaha" : "Menu Navigasi"}
                    </SidebarGroupLabel>
                    <SidebarGroupContent className="mt-2">
                        <SidebarMenu className="space-y-1">
                            {currentNavigation.map((item) => {
                                const Icon = item.icon;
                                const isActive =
                                    item.to === "/home"
                                        ? url === "/" || url === "/home" || url === "/dashboard"
                                        : url.startsWith(item.to);
                                return (
                                    <SidebarMenuItem key={item.name}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={isActive}
                                            className={`w-full justify-start rounded-md px-3 py-2.5 text-[15px] font-medium transition-colors ${
                                                isActive
                                                    ? "bg-black text-white hover:bg-black hover:text-white"
                                                    : "text-gray-700 hover:bg-gray-100 hover:text-black"
                                            }`}
                                        >
                                            <Link
                                                href={item.to}
                                                className="flex items-center gap-3"
                                            >
                                                <Icon className="h-4 w-4 shrink-0" />
                                                <span>{item.name}</span>
                                                {!isAdmin && item.name === "Peminjaman Saya" && (badges?.studentBookings ?? 0) > 0 && (
                                                    <span className="ml-auto rounded-full bg-red-100 px-2 py-0.5 text-[9px] font-bold text-red-700">{badges?.studentBookings}</span>
                                                )}
                                                {!isAdmin && item.name === "Survei" && (badges?.studentSurveys ?? 0) > 0 && (
                                                    <span className="ml-auto rounded-full bg-violet-100 px-2 py-0.5 text-[9px] font-bold text-violet-700">{badges?.studentSurveys}</span>
                                                )}
                                                {isAdmin && item.name === "Pengajuan" && (badges?.tuApplications ?? 0) > 0 && (
                                                    <span className="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-bold text-amber-700">{badges?.tuApplications}</span>
                                                )}
                                                {isAdmin && item.name === "Hasil Survei" && (badges?.tuSurveys ?? 0) > 0 && (
                                                    <span className="ml-auto rounded-full bg-violet-100 px-2 py-0.5 text-[9px] font-bold text-violet-700">{badges?.tuSurveys}</span>
                                                )}
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter className="border-t p-4">
                {user ? (
                    <div className="flex flex-col gap-2">
                        <div className="flex items-center gap-2 px-2 py-1 text-[15px]">
                            <UserIcon className="h-4 w-4 text-muted-foreground shrink-0" />
                            <div className="flex flex-col truncate">
                                <div className="flex items-center gap-1.5">
                                    <span className="font-medium truncate text-gray-900">{user.name}</span>
                                    {isAdmin && (
                                        <span className="rounded bg-gray-100 px-1 py-0.5 text-[9px] font-semibold text-gray-700">
                                            TU
                                        </span>
                                    )}
                                </div>
                                <span className="text-[13px] text-muted-foreground truncate">{user.email}</span>
                            </div>
                        </div>
                        <SidebarSeparator />
                        <SidebarMenu>
                            <SidebarMenuItem>
                                <SidebarMenuButton asChild>
                                    <Link href="/profile" className="flex items-center gap-2 text-gray-700 hover:text-black">
                                        <UserIcon className="h-4 w-4" />
                                        <span>Profil</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                            <SidebarMenuItem>
                                <SidebarMenuButton asChild>
                                    <Link
                                        href="/logout"
                                        method="post"
                                        as="button"
                                        className="flex w-full items-center gap-2 text-red-600 hover:text-red-700 hover:bg-red-50"
                                    >
                                        <LogOut className="h-4 w-4" />
                                        <span>Keluar</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </div>
                ) : (
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton asChild>
                                <Link href="/login" className="flex items-center gap-2 text-gray-700 hover:text-black">
                                    <UserIcon className="h-4 w-4" />
                                    <span>Masuk</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                )}
            </SidebarFooter>
        </Sidebar>
    );
}

export default AppSidebar;
