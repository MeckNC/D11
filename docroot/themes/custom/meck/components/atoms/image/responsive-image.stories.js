import image from './responsive-image.twig';
import component from './responsive-image.component'
import schemaToArgs from "../../../utils/schemaToArgs";
import imageBanner from "../../../images/storybook/image-styles/banner.png"
import imageMobileBanner from "../../../images/storybook/image-styles/mobile_banner.png"

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Atoms/Responsive Image',
  component: 'Responsive Image',
  argTypes: controlArgs,
}

export const DefaultImage = (args) => image({...args});
DefaultImage.args = {
  image: {
    src: imageBanner,
    type: 'Example image title',
    alt: 'Example image alt text',
  },
  sources: [
    {
      srcset: imageBanner + ' 1x',
      media: 'all and (min-width: 1024px)',
      type: 'image/png'
    },
    {
      srcset: imageMobileBanner + ' 1x',
      media: '',
      type: 'image/png'
    }
  ],
}
