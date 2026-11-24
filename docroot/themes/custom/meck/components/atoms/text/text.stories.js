import text from './text.twig';
import component from './text.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Column content/Atoms/Text',
  component: 'Text',
  argTypes: controlArgs
};

export const Text = (args) => text({...args});
Text.args = {text: '<p>Vivamus aliquet elit ac nisl. <strong>Aenean posuere</strong>, tortor sed cursus feugiat, <u>nunc augue blandit nunc</u>, eu <i> lacus. Morbi mollis tellus ac sapien</i>. Maecenas tempus, tellus eget condimentum rhoncus, sem quam semper libero, sit amet adipiscing sem neque sed ipsum.<br> Praesent nonummy mi in odio. Curabitur a felis in nunc fringilla tristique. Fusce risus nisl, viverra et, tempor et, pretium in, sapien. Nunc interdum lacus sit amet orci.</p><p>Vivamus aliquet elit ac nisl. <strong>Aenean posuere</strong>, tortor sed cursus feugiat, <u>nunc augue blandit nunc</u>, eu <i> lacus. Morbi mollis tellus ac sapien</i>. Maecenas tempus, tellus eget condimentum rhoncus, sem quam semper libero, sit amet adipiscing sem neque sed ipsum.<br> Praesent nonummy mi in odio. Curabitur a felis in nunc fringilla tristique. Fusce risus nisl, viverra et, tempor et, pretium in, sapien. Nunc interdum lacus sit amet orci.</p>'};
