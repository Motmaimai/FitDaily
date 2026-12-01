import { Check, ChevronDown } from "lucide-react";
import { useEffect, useRef } from "react";

export default function FilterDropdown({
    label,
    value,
    options,
    onChange,
    fullWidth = false,
}: {
    label: string;
    value: string;
    options: { value: string; label: string }[];
    onChange: (value: string) => void;
    fullWidth?: boolean;
}) {
    const details = useRef<HTMLDetailsElement>(null);
    const trigger = useRef<HTMLElement>(null);

    useEffect(() => {
        function closeOutside(event: PointerEvent) {
            const root = details.current;
            if (
                root?.open &&
                event.target instanceof Node &&
                !root.contains(event.target)
            )
                root.open = false;
        }
        document.addEventListener("pointerdown", closeOutside);
        return () => document.removeEventListener("pointerdown", closeOutside);
    }, []);

    return (
        <details
            ref={details}
            className={`group relative w-full ${fullWidth ? "" : "sm:w-64"}`}
            onBlur={(event) => {
                if (
                    event.relatedTarget &&
                    !event.currentTarget.contains(event.relatedTarget)
                )
                    event.currentTarget.open = false;
            }}
            onKeyDown={(event) => {
                if (event.key === "Escape" && event.currentTarget.open) {
                    event.preventDefault();
                    event.currentTarget.open = false;
                    trigger.current?.focus();
                }
            }}
        >
            <summary
                ref={trigger}
                className="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-xl border border-line bg-surface px-3 py-2 shadow-sm marker:content-none [&::-webkit-details-marker]:hidden focus-visible:outline-2 focus-visible:outline-primary"
            >
                <span className="min-w-0">
                    <span className="block text-xs font-medium text-muted">
                        {label}
                    </span>
                    <span className="block text-sm font-semibold">
                        {
                            options.find((option) => option.value === value)
                                ?.label
                        }
                    </span>
                </span>
                <ChevronDown
                    size={17}
                    className="shrink-0 text-muted group-open:rotate-180"
                    aria-hidden="true"
                />
            </summary>
            <ul
                className="absolute inset-x-0 top-full z-10 mt-2 rounded-xl border border-line bg-surface p-1.5 shadow-lg"
                aria-label={label}
            >
                {options.map((option) => (
                    <li key={option.value}>
                        <button
                            type="button"
                            aria-pressed={value === option.value}
                            className="flex min-h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-lg px-3 text-left text-sm hover:bg-canvas aria-pressed:bg-mint aria-pressed:font-semibold aria-pressed:text-primary-dark focus-visible:outline-2 focus-visible:outline-primary"
                            onClick={() => {
                                if (details.current)
                                    details.current.open = false;
                                trigger.current?.focus();
                                onChange(option.value);
                            }}
                        >
                            {option.label}
                            {value === option.value && (
                                <Check size={16} aria-hidden="true" />
                            )}
                        </button>
                    </li>
                ))}
            </ul>
        </details>
    );
}
