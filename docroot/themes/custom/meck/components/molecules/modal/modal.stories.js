import modal from './modal.twig';
import component from './modal.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import('./modal');

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Modal',
  component: 'Modal',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Modal component

Source: https://designsystem.digital.gov/components/modal/

@TODO more than one of these breaks atm.

`,
      },
    },
  },
};

export const Modal = (args) => modal({...args});
Modal.args = {
  id: 'example-modal-1',
  buttonText: 'Open default modal',
  modalContent: {
    modalHeading: 'Are you sure you want to continue?',
    modalDescription: ' <p id="modal-1-description">You have unsaved changes that will be lost.</p>',
    modalFooter: {
      items: [
        {text:'Continue without saving', closeModal:true,},
        {text:'Go back', unstyled:true, closeModal:true,classNames:'padding-105 text-center'},
      ],
    },
  },
  large: false,
  forcedAction: false,
};
// @TODO more than one of these breaks atm.
// export const LargeModal = (args) => modal({...args});
// LargeModal.args = {
//   id: 'example-modal-2',
//   buttonText: 'Open large modal',
//   modalContent: {
//     modalHeading: 'Are you sure you want to continue?',
//     modalDescription: ' <p id="modal-1-description">You have unsaved changes that will be lost.</p>',
//     modalFooter: {
//       items: [
//         {text:'Continue without saving', closeModal:true,},
//         {text:'Go back', unstyled:true, closeModal:true,classNames:'padding-105 text-center'},
//       ],
//     },
//   },
//   large: true,
//   forcedAction: false,
// };

// export const ModalForcedAction = (args) => modal({...args});
// ModalForcedAction.args = {
//   id: 'example-modal-3',
//   buttonText: 'Open modal with forced action',
//   modalContent: {
//     modalHeading: 'Are you sure you want to continue?',
//     modalDescription: ' <p id="modal-1-description">You have unsaved changes that will be lost.</p>',
//     modalFooter: {
//       items: [
//         {text:'Continue without saving', closeModal:true,},
//         {text:'Go back', unstyled:true, closeModal:true,classNames:'padding-105 text-center'},
//       ],
//     },
//   },
//   large: false,
//   forcedAction: true,
// };
