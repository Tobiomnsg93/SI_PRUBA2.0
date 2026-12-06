import React, { PropsWithChildren, ReactNode } from "react";
import { Link, usePage } from "@inertiajs/react";
import { AppSidebar } from "@/Components/AppSidebar";
import { Button } from "@/Components/ui/button";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/Components/ui/dropdown-menu";
import { User, LogOut } from "lucide-react";

export { AppSidebar };

export default function Header({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const pageProps = usePage().props as {
        auth?: { user?: { name: string; email: string } };
    };
    const user = pageProps.auth?.user;

    return (
        <header className="sticky top-0 z-20 w-full border-b bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/60">
            <div className="flex py-5 items-center justify-between px-5 sm:px-8">
                {/* Left section: Judul brand (tanpa icon burger) */}
                <div className="flex items-center gap-3">
                    <Link href="/home" className="flex items-center gap-2">
                        <span className="text-2xl font-bold tracking-wider font-kaisei text-black">
                            SIPRUBA
                        </span>
                    </Link>
                </div>

                {/* Right section: User Profile / Auth */}
                <div className="flex items-center gap-2">
                    {user ? (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="ghost"
                                    className="flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-black"
                                >
                                    <div className="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-700">
                                        <User className="h-4 w-4" />
                                    </div>
                                    <span className="hidden sm:inline-block">
                                        {user.name}
                                    </span>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-56">
                                <DropdownMenuLabel>
                                    <div className="flex flex-col space-y-1">
                                        <p className="text-sm font-medium leading-none">
                                            {user.name}
                                        </p>
                                        <p className="text-xs leading-none text-muted-foreground">
                                            {user.email}
                                        </p>
                                    </div>
                                </DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem asChild>
                                    <Link
                                        href="/profile"
                                        className="w-full flex items-center gap-2 cursor-pointer"
                                    >
                                        <User className="h-4 w-4" />
                                        <span>Profil</span>
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem asChild>
                                    <Link
                                        href="/logout"
                                        method="post"
                                        as="button"
                                        className="w-full flex items-center gap-2 text-destructive cursor-pointer"
                                    >
                                        <LogOut className="h-4 w-4" />
                                        <span>Keluar</span>
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    ) : (
                        <div className="flex items-center gap-2">
                            <Button asChild variant="outline" size="sm">
                                <Link href="/login">Masuk</Link>
                            </Button>
                            <Button asChild size="sm">
                                <Link href="/register">Daftar</Link>
                            </Button>
                        </div>
                    )}
                </div>
            </div>

            {/* Optional sub-header for pages like Profile */}
            {header && (
                <div className="border-t bg-gray-50 px-4 py-3 sm:px-6">
                    {header}
                </div>
            )}
            {children}
        </header>
    );
}
