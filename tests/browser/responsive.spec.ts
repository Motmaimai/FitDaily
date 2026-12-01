import { expect, test } from "@playwright/test";

const capture = process.env.CALO_CAPTURE ?? "";
const sizes = [
    [1920, 1080],
    [1440, 900],
    [1280, 800],
    [768, 1024],
    [390, 844],
    [360, 800],
    [1024, 768],
    [430, 932],
];

test("keeps sign-in and password recovery connected", async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 800 });
    await page.goto("/login");
    await expect(
        page.getByRole("heading", { name: "Đăng nhập" }),
    ).toBeVisible();
    await page.getByRole("button", { name: "Hiện mật khẩu" }).click();
    await expect(page.getByLabel("Mật khẩu", { exact: true })).toHaveAttribute(
        "type",
        "text",
    );
    await page.getByRole("link", { name: "Quên mật khẩu?" }).click();
    await expect(
        page.getByRole("heading", { name: "Quên mật khẩu" }),
    ).toBeVisible();
    await expect(
        page.getByRole("button", { name: "Gửi liên kết" }),
    ).toBeVisible();
    await page.getByRole("link", { name: "Quay lại đăng nhập" }).click();
    await expect(page.getByLabel("Mật khẩu", { exact: true })).toHaveAttribute(
        "type",
        "password",
    );
    await page.getByRole("link", { name: "Tạo tài khoản" }).click();
    await expect(
        page.getByRole("heading", { name: "Tạo tài khoản" }),
    ).toBeVisible();
});

test("shows standard recipe portions when the demo profile needs guidance", async ({
    page,
}) => {
    await page.goto("/login");
    await page.getByLabel("Email").fill("demo10@fitdaily.example");
    await page
        .getByLabel("Mật khẩu", { exact: true })
        .fill("FitDaily-Demo-2026!");
    await page.getByRole("button", { name: "Đăng nhập", exact: true }).click();
    await expect(page).toHaveURL(/\/dashboard$/, { timeout: 45000 });
    await expect(
        page.getByRole("heading", { name: "Tham khảo món theo bữa" }),
    ).toBeVisible();
    await expect(
        page.getByText("Calo tính theo khẩu phần của công thức trong kho."),
    ).toBeVisible();
    for (const meal of ["Bữa sáng", "Bữa trưa", "Bữa tối"]) {
        await expect(
            page.getByRole("region", { name: meal }).getByRole("link"),
        ).toHaveCount(2);
    }
    await expect(
        page.getByText(/Hồ sơ đang bật mục Cần hướng dẫn dinh dưỡng cá nhân/),
    ).toBeVisible();
    await expect(
        page.getByText("Chưa có ước tính", { exact: true }),
    ).toBeVisible();
    await expect(
        page.getByRole("link", { name: "Kiểm tra khai báo" }),
    ).toHaveAttribute("href", "/ho-so-suc-khoe?edit=1");
});

for (const width of [360, 1440]) {
    test(`shows all three registration steps at ${width}px`, async ({
        page,
    }) => {
        await page.setViewportSize({ width, height: 800 });
        await page.goto("/register");
        const currentStep = page.locator('[aria-current="step"]');
        await expect(currentStep).toHaveText("1Tài khoản");
        await page.getByLabel("Họ và tên").fill("Khách Kiểm Thử");
        await page.getByLabel("Email").fill("registration-ui@example.test");
        await page
            .getByLabel("Mật khẩu", { exact: true })
            .fill("FitDaily-Test-123");
        await page.getByRole("button", { name: "Hiện mật khẩu" }).click();
        await expect(
            page.getByLabel("Mật khẩu", { exact: true }),
        ).toHaveAttribute("type", "text");
        await page.getByRole("button", { name: "Ẩn mật khẩu" }).click();
        await page.getByLabel("Xác nhận mật khẩu").fill("FitDaily-Test-123");
        await page.getByRole("button", { name: "Tiếp tục" }).click();
        await expect(currentStep).toHaveText("2Thể trạng");

        await page.getByLabel("Tuổi", { exact: true }).fill("26");
        await page.getByLabel("Chiều cao (cm)").fill("165");
        await page.getByLabel("Cân nặng (kg)").fill("70");
        await page
            .getByLabel("Giới tính dùng trong công thức")
            .selectOption("male");
        await page.getByRole("button", { name: "Tiếp tục" }).click();
        await expect(currentStep).toHaveText("3Xác nhận");
        await expect(
            page.getByRole("heading", { name: "Kiểm tra thông tin" }),
        ).toBeFocused();
        await expect(
            page.getByText("26 tuổi · Nam · 165 cm · 70 kg"),
        ).toBeVisible();
        await page.getByRole("button", { name: "Quay lại" }).click();
        await expect(page.getByLabel("Cân nặng (kg)")).toHaveValue("70");
        await page.getByRole("button", { name: "Tiếp tục" }).click();
        await expect(page.getByText("FitDaily-Test-123")).toHaveCount(0);
        await page.getByLabel(/Tôi đồng ý lưu/).check();
        await expect(
            page.getByRole("button", { name: "Bắt đầu khám phá món ăn" }),
        ).toBeEnabled();
        expect(
            await page.evaluate(() => document.documentElement.scrollWidth),
        ).toBeLessThanOrEqual(width);
    });
}

for (const [width, height] of sizes) {
    test(`public and account layout at ${width}×${height}`, async ({
        page,
    }) => {
        await page.setViewportSize({ width, height });
        const pageErrors: string[] = [];
        page.on("pageerror", (error) => pageErrors.push(error.message));
        const fits = () =>
            page.evaluate(
                () =>
                    document.documentElement.scrollWidth <=
                    window.innerWidth + 1,
            );
        await page.goto("/");
        await expect(page.locator("h1")).toBeVisible();
        expect(await fits()).toBe(true);
        if (capture)
            await page.screenshot({
                path: `docs/screenshots/${capture}-home-${width}.png`,
                fullPage: true,
                animations: "disabled",
            });

        await page.goto("/login");
        const demo = String(
            width === 1024
                ? 8
                : width === 430
                  ? 9
                  : sizes.findIndex(([candidate]) => candidate === width) + 1,
        ).padStart(2, "0");
        await page.getByLabel("Email").fill(`demo${demo}@fitdaily.example`);
        await page
            .getByLabel("Mật khẩu", { exact: true })
            .fill("FitDaily-Demo-2026!");
        await page
            .getByRole("button", { name: "Đăng nhập", exact: true })
            .click();
        await expect(page).toHaveURL(/\/dashboard$/);
        await expect(
            page.getByText("Năng lượng lúc nghỉ (BMR)", { exact: true }),
        ).toBeVisible();
        await expect(
            page.getByText("Tổng tiêu hao (TDEE)", { exact: true }),
        ).toBeVisible();
        await expect(page.locator("h1")).toBeVisible();
        await expect(
            page.getByRole("heading", { name: "Lịch bữa ăn" }),
        ).toBeVisible();
        for (const meal of ["Bữa sáng", "Bữa trưa", "Bữa tối"]) {
            await expect(
                page.getByRole("region", { name: meal }).getByRole("link"),
            ).toHaveCount(2);
        }
        await expect(page.getByText(/Calo đã ghi|Tôi đã ăn/)).toHaveCount(0);
        expect(await fits()).toBe(true);
        if (width >= 1024) {
            const sidebar = await page
                .locator(".food-app > aside")
                .boundingBox();
            const banner = await page
                .locator(".food-app-content > main > header")
                .boundingBox();
            expect(sidebar).not.toBeNull();
            expect(banner).not.toBeNull();
            if (sidebar && banner) {
                expect(banner.x - sidebar.x - sidebar.width).toBeCloseTo(24, 0);
                expect(banner.y).toBeCloseTo(sidebar.y, 0);
                const rightMargin =
                    (await page.evaluate(
                        () => document.documentElement.clientWidth,
                    )) -
                    banner.x -
                    banner.width;
                expect(rightMargin).toBeCloseTo(sidebar.x, 0);
                expect(sidebar.x).toBeLessThanOrEqual(32);
                expect(sidebar.width).toBeCloseTo(
                    Math.min(256, Math.max(240, width * 0.17)),
                    0,
                );
            }
        }
        if (capture)
            await page.screenshot({
                path: `docs/screenshots/${capture}-dashboard-${width}.png`,
                fullPage: true,
                animations: "disabled",
            });

        if (capture !== "before" && (width === 390 || width === 1440)) {
            const calendar = page.getByRole("group", {
                name: "Lịch bữa ăn theo tháng",
            });
            const todayCell = calendar.locator('[aria-current="date"]');
            expect(
                await calendar.getByRole("button").count(),
            ).toBeGreaterThanOrEqual(28);
            await expect(todayCell).toHaveAttribute("aria-pressed", "true");
            await expect(
                page.getByRole("heading", {
                    name: "Lịch sử thể trạng",
                    exact: true,
                }),
            ).toBeVisible();

            if (width === 1440) {
                const breakfast = page.getByRole("region", {
                    name: "Bữa sáng",
                });
                const save = breakfast
                    .getByRole("button", { name: /^Xác nhận đã ăn/ })
                    .first();
                const undo = breakfast.getByRole("button", {
                    name: /^Bỏ xác nhận/,
                });
                if (await undo.isVisible()) {
                    await undo.click();
                    await expect(undo).toHaveCount(0);
                }
                await save.click();
                await expect(undo).toBeVisible();
                await expect(todayCell).toHaveAccessibleName(/bữa đã xác nhận/);
                await expect(todayCell).toHaveAccessibleName(
                    /đã ăn [\d.,]+ kcal/,
                );
                await page
                    .getByRole("button", { name: "Tháng trước", exact: true })
                    .click();
                await expect(page).toHaveURL(/month=/);
                await page
                    .getByRole("button", { name: "Hôm nay", exact: true })
                    .click();
                await expect(undo).toBeVisible();
                await undo.click();
                await expect(save).toBeVisible();
            }
            await expect(
                page.getByRole("heading", { name: "Lịch bữa ăn" }),
            ).toBeVisible();
            const navigation = page.getByRole("navigation", {
                name:
                    width === 390 ? "Điều hướng nhanh" : "Điều hướng ứng dụng",
            });
            await expect(navigation).toBeVisible();
            for (const extra of width === 390
                ? [320, 375, 414, 430]
                : [1024, 1920]) {
                await page.setViewportSize({ width: extra, height });
                await expect
                    .poll(fits, { message: `dashboard at ${extra}px` })
                    .toBe(true);
            }
            await page.setViewportSize({ width, height });
            for (const route of [
                "/mon-an/bua-sang",
                "/mon-an/bua-trua",
                "/mon-an/bua-toi",
                "/ho-so-suc-khoe",
                "/mon-an",
                "/yeu-thich",
                "/suc-khoe/lich-su",
                "/goi-dich-vu",
                "/mon-an/fitdaily-demo-banh-mi-trung",
                "/cong-cu-nang-luong",
            ]) {
                const response = await page.goto(route);
                expect(response?.ok(), route).toBe(true);
                await expect(page.locator("h1")).toBeVisible();
                expect(await fits(), route).toBe(true);
                if (route === "/yeu-thich") {
                    await expect(
                        page.getByRole("heading", {
                            name: "Món yêu thích",
                            exact: true,
                        }),
                    ).toBeVisible();
                    await page
                        .locator("summary")
                        .filter({ hasText: "Sắp xếp" })
                        .click();
                    await page
                        .getByRole("button", { name: "Theo tên", exact: true })
                        .click();
                    await page
                        .getByRole("button", { name: "Lọc món đã lưu" })
                        .click();
                    await expect(page).toHaveURL(/saved_sort=name/);
                }
                if (route === "/mon-an") {
                    if (width === 1440) {
                        const tile = page.getByRole("listitem").filter({
                            has: page.getByRole("heading", {
                                name: "Demo · Bánh mì trứng",
                            }),
                        });
                        await expect(tile.locator("img")).toBeVisible();
                        const heart = tile.getByRole("button");
                        const initial =
                            await heart.getAttribute("aria-pressed");
                        await Promise.all([
                            page.waitForResponse(
                                (response) =>
                                    response.request().method() === "PUT" &&
                                    response.url().includes("/yeu-thich/") &&
                                    response.ok(),
                            ),
                            heart.click(),
                        ]);
                        await expect(heart).toHaveAttribute(
                            "aria-pressed",
                            initial === "true" ? "false" : "true",
                        );
                        await expect(page).toHaveURL(/\/mon-an(?:\?q=)?$/);
                        await page.reload();
                        await expect(heart).toHaveAttribute(
                            "aria-pressed",
                            initial === "true" ? "false" : "true",
                        );
                        await Promise.all([
                            page.waitForResponse(
                                (response) =>
                                    response.request().method() === "PUT" &&
                                    response.url().includes("/yeu-thich/") &&
                                    response.ok(),
                            ),
                            heart.click(),
                        ]);
                        await expect(heart).toHaveAttribute(
                            "aria-pressed",
                            initial ?? "false",
                        );
                    }
                    if (width === 390)
                        await page
                            .getByRole("button", {
                                name: "Bộ lọc",
                                exact: true,
                            })
                            .click();
                    await page.getByLabel("Calo tối đa").fill("140");
                    await page
                        .getByRole("button", { name: "Áp dụng bộ lọc" })
                        .click();
                    await expect(page).toHaveURL(/max_kcal=140/);
                    await expect(
                        page.getByText("108 kcal / 100 g"),
                    ).toBeVisible();
                    await expect(
                        page.getByText("195 kcal / 100 g"),
                    ).toHaveCount(0);
                    await page
                        .getByRole("link", { name: "Bỏ lọc Đến" })
                        .click();
                    await expect(page).toHaveURL(/\/mon-an(?:\?q=)?$/);
                }
                if (route === "/suc-khoe/lich-su") {
                    await page.getByRole("button", { name: "90 ngày" }).click();
                    await expect(
                        page.getByRole("button", { name: "90 ngày" }),
                    ).toHaveAttribute("aria-pressed", "true");
                    await page
                        .getByRole("button", { name: "BMI", exact: true })
                        .click();
                    await expect(
                        page.getByRole("heading", {
                            name: "Xu hướng thể trạng",
                        }),
                    ).toBeVisible();
                    await expect(
                        page.getByText(/BMI là chỉ số tham khảo/),
                    ).toBeVisible();
                    expect(await fits(), route).toBe(true);
                }
                if (route === "/ho-so-suc-khoe") {
                    await page
                        .getByRole("link", { name: "Chỉnh sửa hồ sơ" })
                        .click();
                    const weight = page.getByLabel("Cân nặng (kg)");
                    await expect(weight).not.toHaveValue("");
                    const preferences = page.getByText(
                        "Thêm sở thích, món cần tránh và ngân sách",
                    );
                    const budget = page.getByLabel("Ngân sách mỗi ngày (₫)");
                    await expect(budget).toBeHidden();
                    await preferences.click();
                    await budget.fill("75000");
                    await preferences.click();
                    await expect(budget).toBeHidden();
                    await preferences.click();
                    await expect(budget).toHaveValue("75000");
                    expect(await fits(), route).toBe(true);
                    await expect(
                        page.getByRole("button", { name: "Lưu hồ sơ" }),
                    ).toBeVisible();
                }
            }
        }
        expect(pageErrors).toEqual([]);
    });
}
