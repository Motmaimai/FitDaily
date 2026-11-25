import { defineConfig } from "@playwright/test";

export default defineConfig({
    testDir: "./tests/browser",
    outputDir: ".fitdaily-composer/browser-results",
    fullyParallel: false,
    workers: 1,
    timeout: 90000,
    expect: { timeout: 12000 },
    reporter: "list",
    use: {
        baseURL: process.env.CALO_BROWSER_URL ?? "http://127.0.0.1:8125",
        channel: process.env.CALO_BROWSER_CHANNEL ?? "msedge",
        screenshot: "only-on-failure",
    },
});
