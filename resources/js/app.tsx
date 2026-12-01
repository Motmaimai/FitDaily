import "../css/app.css";
import "@fontsource/be-vietnam-pro/latin-400.css";
import "@fontsource/be-vietnam-pro/vietnamese-400.css";
import "@fontsource/be-vietnam-pro/latin-500.css";
import "@fontsource/be-vietnam-pro/vietnamese-500.css";
import "@fontsource/be-vietnam-pro/latin-600.css";
import "@fontsource/be-vietnam-pro/vietnamese-600.css";
import "@fontsource/be-vietnam-pro/latin-700.css";
import "@fontsource/be-vietnam-pro/vietnamese-700.css";
import { createInertiaApp } from "@inertiajs/react";
import type { ComponentType, ReactNode } from "react";
import { createRoot } from "react-dom/client";
import AppLayout from "./components/AppLayout";
import { brand } from "./components/BrandLogo";

if (
    import.meta.env.PROD &&
    window.isSecureContext &&
    "serviceWorker" in navigator
) {
    window.addEventListener(
        "load",
        () => {
            void navigator.serviceWorker
                .register("/sw.js")
                .catch(() => undefined);
        },
        { once: true },
    );
}

type Page = ComponentType & { layout?: (page: ReactNode) => ReactNode };
const pages = import.meta.glob<{ default: Page }>("./pages/*.tsx");
const accountPages = new Set([
    "Dashboard",
    "HealthHistory",
    "HealthProfile",
    "Plans",
    "MealScan",
    "Checkout",
    "Coach",
    "Energy",
    "Catalog",
    "Onboarding",
]);

void createInertiaApp({
    title: (title) => (title ? `${title} · ${brand}` : brand),
    resolve: async (name) => {
        const page = pages[`./pages/${name}.tsx`];
        if (!page) throw new Error(`Unknown page ${name}`);
        const { default: Component } = await page();
        if (accountPages.has(name))
            Component.layout ??= (page) => <AppLayout>{page}</AppLayout>;
        return Component;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
