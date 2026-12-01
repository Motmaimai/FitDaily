import { Head } from "@inertiajs/react";

export default function Home({
    landingMarkup,
    landingTitle,
}: {
    landingMarkup: string;
    landingTitle: string;
}) {
    return (
        <>
            <Head title={landingTitle} />
            <div
                className="bg-canvas"
                dangerouslySetInnerHTML={{ __html: landingMarkup }}
            />
        </>
    );
}
