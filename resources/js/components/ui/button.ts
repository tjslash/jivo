import { defineComponent, h, mergeProps, type PropType } from 'vue';
import { cn } from '@/lib/utils';

const variants = {
    default: 'bg-primary text-primary-foreground hover:bg-primary/90',
    secondary: 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
};

const sizes = {
    default: 'h-10 px-4 py-2',
};

export const Button = defineComponent({
    inheritAttrs: false,
    props: {
        variant: {
            type: String as PropType<keyof typeof variants>,
            default: 'default',
        },
        size: {
            type: String as PropType<keyof typeof sizes>,
            default: 'default',
        },
    },
    setup(props, { attrs, slots }) {
        return () =>
            h(
                'button',
                mergeProps(attrs, {
                    class: cn(
                        'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50',
                        variants[props.variant],
                        sizes[props.size],
                    ),
                }),
                slots.default?.(),
            );
    },
});
