import { defineComponent, h, mergeProps } from 'vue';
import { cn } from '@/lib/utils';

export const Label = defineComponent({
    inheritAttrs: false,
    props: {
        htmlFor: String,
    },
    setup(props, { attrs, slots }) {
        return () =>
            h(
                'label',
                mergeProps(attrs, {
                    for: props.htmlFor ?? attrs.for,
                    class: cn(
                        'text-sm leading-none font-medium peer-disabled:cursor-not-allowed peer-disabled:opacity-70',
                        attrs.class,
                    ),
                }),
                slots.default?.(),
            );
    },
});
