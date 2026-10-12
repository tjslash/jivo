import { defineComponent, h, mergeProps } from 'vue';
import { cn } from '@/lib/utils';

export const Checkbox = defineComponent({
    inheritAttrs: false,
    setup(_, { attrs }) {
        return () =>
            h(
                'input',
                mergeProps(attrs, {
                    type: 'checkbox',
                    class: cn(
                        'border-input text-primary focus-visible:ring-ring size-4 rounded border shadow-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50',
                        attrs.class,
                    ),
                }),
            );
    },
});
