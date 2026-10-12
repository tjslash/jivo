import { defineComponent, h, mergeProps } from 'vue';
import { cn } from '@/lib/utils';

export const Input = defineComponent({
    inheritAttrs: false,
    setup(_, { attrs }) {
        return () =>
            h(
                'input',
                mergeProps(attrs, {
                    class: cn(
                        'border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex h-10 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50',
                        attrs.class,
                    ),
                }),
            );
    },
});
