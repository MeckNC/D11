import threeColumnImageText from './card-image-information.twig';
import component from './card-image-information.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/350x179.png';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Image information',
  component: 'Image information',
  argTypes: controlArgs,
};

export const Card = (args) => threeColumnImageText({...args});
Card.args = {
  cardName: '<strong>Printable Signs & Flyers</strong>',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  details: '<p class="card-image-information--detailText">Download these \n' +
  ' free safety signs for businesses. Click to download</p>\n'+
  '<p class="grayText">Download General Safety Signs</p>\n'+
  '<p><a href="">Caution - No Entry Without Mask</a> <br>'+
  '<a href="">Masks Protect You and Me</a> <br>'+
  '<a href="">Maintain Healthy Distance</a> <br>'+
  '<a href="">Slow the Spread</a> <br>'+
  '<a href="">Wash Your Hands</a> <br>'+
  '<a href="">Lobby Not Accepting Visitors</a></p>'
};
