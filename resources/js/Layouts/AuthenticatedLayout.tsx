import React, { PropsWithChildren, ReactNode } from "react";
import Header from "@/Components/Header";
import Footer from "@/Components/Footer";
import { SidebarProvider } from "@/Components/ui/sidebar";
import { AppSidebar } from "@/Components/AppSidebar";

export default function Authenticated({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    return (
        <SidebarProvider defaultOpen={false}>
            <AppSidebar />
            <div className="flex flex-col flex-1 min-w-0 w-full min-h-screen">
                <Header header={header} />
                <main className="sipruba-ui flex-1">{children}</main>
                <Footer />
            </div>
        </SidebarProvider>
    );
}
