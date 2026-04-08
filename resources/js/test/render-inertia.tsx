import { render } from '@testing-library/react';
import type { ReactNode } from 'react';
import { setInertiaProps, setInertiaUrl } from '@/test/setup';

type InertiaProps = Record<string, unknown>;
type RenderInertiaOptions = {
    props?: InertiaProps;
    url?: string;
};

export function renderInertia(ui: ReactNode, propsOrOptions: InertiaProps | RenderInertiaOptions = {}) {
    const options = propsOrOptions as InertiaProps & RenderInertiaOptions;
    const props = options.props ?? ('props' in options || 'url' in options ? {} : (options as InertiaProps));
    const url = options.url ?? '/dashboard';

    setInertiaProps(props);
    setInertiaUrl(url);
    return render(<>{ui}</>);
}
