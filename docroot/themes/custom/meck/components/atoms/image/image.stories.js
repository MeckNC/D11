import image from './image.twig';
import component from './image.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import imageBanner from "../../../images/storybook/image-styles/banner.png"
import imageMobileBanner from "../../../images/storybook/image-styles/mobile_banner.png"

let controlArgs = schemaToArgs(component.schema);


export default {
  title: 'Column content/Image',
  component: 'Image',
  argTypes: controlArgs,
}

export const DefaultImage = (args) => image({...args});
DefaultImage.args = {
  src: imageBanner,
  title: 'Example image title',
  alt: 'Example image alt text',
}

export const BackgroundImage = (args) => image({...args});
BackgroundImage.args = {
  src: imageBanner,
  title: 'Example image title',
  alt: 'Example image alt text',
  background: true,
  classNames: 'storybook--background-image',
}

export const SrcsetImage = (args) => image({...args});
SrcsetImage.args = {
  src: imageBanner,
  title: 'Example image title',
  alt: 'Example image alt text',
  srcset: imageBanner + ' 1400w,' + imageMobileBanner + ' 376w',
  sizes: imageBanner + ' 496w,' + imageMobileBanner + ' 1400w'
}

export const ImageWithClass = (args) => image({...args});
ImageWithClass.args = {
  src: imageBanner,
  title: 'Example image title',
  alt: 'Example image alt text',
  classNames: 'new-class'
}
