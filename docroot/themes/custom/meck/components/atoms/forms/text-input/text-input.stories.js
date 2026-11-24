import textinput from './text-input.twig';
import component from './text-input.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Text Input',
  component: 'Text-Input',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Text input component

Source: https://designsystem.digital.gov/components/text-input/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const DefaultTextInput = (args) => textinput({...args});
DefaultTextInput.args = {label:{text:'Text input label',id:'default-text-input'}, inputBox:{name:'default-text-input',id:'default-text-input',type: 'text',}};

export const FocusedTextInput = (args) => textinput({...args});
FocusedTextInput.args = {label:{text:'Text input focused',id:'focused-text-input'}, inputBox: {name:'focused-text-input', id:'focused-text-input', type:'text', focused:true},};

export const TextInputError = (args) => textinput({...args});
TextInputError.args = {label:{text:'Text input error',id:'error-text-input',error:true}, inputBox:{name:'error-text-input', id:'error-text-input', type:'text',validationStatus:'error'},};

export const TextInputSuccess = (args) => textinput({...args});
TextInputSuccess.args = {label:{id:'success-text-input',text:'Text input success',}, inputBox: {id:'success-text-input',name:'success-text-input',type:'text', validationStatus:'success'}};

export const TextInputWithCharacterCount = (args) => textinput({...args});
TextInputWithCharacterCount.args = {
  label:{id:'character-count-text-input', text:'Text input with character count',},
  inputBox: {id:'character-count-text-input', name:'character-count-text-input', type:'text', maxLength:25, },
  msgPre:{id:'character-count-text-input-hint', text:'This is an input with a character counter.', hint:true},
  msgPost:{id:'character-count-text-input-info', maxLength: 25, hint:true}
};

export const TextArea = (args) => textinput({...args});
TextArea.args = {label:{ id:'textarea-input', text:'Text area',}, inputBox:{ id:'textarea-input', name:'textarea-input', type:'textarea',},};



