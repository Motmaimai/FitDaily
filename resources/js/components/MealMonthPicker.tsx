import { vi } from "date-fns/locale/vi";
import { CalendarDays, ChevronDown } from "lucide-react";
import { forwardRef, type ComponentPropsWithoutRef } from "react";
import DatePicker from "react-datepicker";
import "react-datepicker/dist/react-datepicker.css";

function localMonth(value: string) {
    const [year, month] = value.split("-").map(Number);
    return new Date(year, month - 1, 1);
}

const MonthTrigger = forwardRef<
    HTMLButtonElement,
    ComponentPropsWithoutRef<"button"> & { value?: string }
>(function MonthTrigger({ value, ...props }, ref) {
    return (
        <button
            {...props}
            ref={ref}
            type="button"
            className="flex min-h-11 items-center gap-2 rounded-lg px-3 text-sm font-semibold whitespace-nowrap text-primary-dark hover:bg-mint focus-visible:outline-2 focus-visible:outline-primary disabled:opacity-60"
        >
            <CalendarDays size={17} aria-hidden="true" />
            <span>{value}</span>
            <ChevronDown size={15} aria-hidden="true" />
        </button>
    );
});

export default function MealMonthPicker({
    month,
    max,
    disabled,
    onChange,
}: {
    month: string;
    max: string;
    disabled: boolean;
    onChange: (month: string) => void;
}) {
    return (
        <DatePicker
            selected={localMonth(month)}
            minDate={localMonth("1000-01")}
            maxDate={localMonth(max)}
            locale={vi}
            dateFormat="'Tháng' M, yyyy"
            showMonthYearPicker
            showFullMonthYearPicker
            disabled={disabled}
            ariaLabel="Chọn tháng và năm"
            previousYearButtonLabel="Năm trước"
            nextYearButtonLabel="Năm sau"
            customInput={<MonthTrigger aria-label="Chọn tháng và năm" />}
            calendarClassName="meal-month-calendar"
            popperClassName="meal-month-popper"
            popperPlacement="bottom-start"
            showPopperArrow={false}
            onChange={(date: Date | null) => {
                if (date)
                    onChange(
                        `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}`,
                    );
            }}
        />
    );
}
