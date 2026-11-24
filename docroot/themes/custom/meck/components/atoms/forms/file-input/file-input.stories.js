import fileinput from './file-input.twig';
import component from './file-input.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import('./file-input.js');

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/File Input',
  component: 'File-Input',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 File input component

Source: https://designsystem.digital.gov/components/file-input/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const FileInput = (args) => fileinput({...args});
FileInput.args = {
  label:{text:'Input accepts a single file', id:'file-input-single'},
  inputBox:{name:'file-input-single', id:'file-input-single', type:'file', classNames:'usa-file-input'}
};

export const FileInputMultiple = (args) => fileinput({...args});
FileInputMultiple.args = {
  label:{text:'Input accepts multiple files', id:'file-input-multiple'},
  inputBox:{name:'file-input-multiple', id:'file-input-multiple', type:'file', classNames:'usa-file-input', multiple:true},
  msg:{id:'file-input-multiple-hint', text:'Select one or more files', hint:true},
};

export const FileInputSpecificType = (args) => fileinput({...args});
FileInputSpecificType.args = {
  label:{text:'Input accepts only specific file types', id:'file-input-specific'},
  inputBox:{name:'file-input-specific', id:'file-input-specific', type:'file', classNames:'usa-file-input', multiple:true, accepts:'.pdf,.txt'},
  msg:{id:'file-input-specific-hint', text:'Select PDF or TXT files', hint:true},
};

export const FileInputWildcard = (args) => fileinput({...args});
FileInputWildcard.args = {
  label:{text:'Input accepts any kind of image', id:'file-input-wildcard'},
  inputBox:{name:'file-input-wildcard', id:'file-input-wildcard', type:'file', classNames:'usa-file-input', multiple:true, accepts:'image/*'},
  msg:{id:'file-input-wildcard-hint', text:'Select any type of image format', hint:true},
};

export const FileInputWithError = (args) => fileinput({...args});
FileInputWithError.args = {
  label:{text:'Input has an error', id:'file-input-error', error:true},
  inputBox:{name:'file-input-error', id:'file-input-error', type:'file', classNames:'usa-file-input'},
  msg: {id:'file-input-error-hint', text:'Select any valid file', hint:true},
  errMsg:{id:'file-input-error-alert', text:'Display a helpful error message', error:true},
};

export const FileInputDisabled = (args) => fileinput({...args});
FileInputDisabled.args = {
  label:{text:'Input in a disabled state', id:'file-input-disabled'},
  inputBox:{name:'file-input-disabled', id:'file-input-disabled', type:'file', disabled:true},
};
