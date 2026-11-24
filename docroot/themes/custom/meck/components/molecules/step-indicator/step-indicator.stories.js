import stepIndicator from './step-indicator.twig';
import component from './step-indicator.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Step indicator',
  component: 'Step-indicator',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Step indicator component

Source: https://designsystem.digital.gov/components/step-indicator/
`,
      },
    },
  },
};

export const StepIndicator = (args) => stepIndicator({...args});
StepIndicator.args = {
  processHeading: 'Supporting documents',
  stepItems: [
    {
      label: 'Personal information',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'current',
    },
    {
      label: 'Signature',
      status: 'not-completed',
    },
    {
      label: 'Review and submit',
      status: 'not-completed',
    },
  ],
};

export const NoLabelStepIndicator = (args) => stepIndicator({...args});
NoLabelStepIndicator.args = {
  processHeading: 'Supporting documents',
  stepItems: [
    {
      label: 'Personal information',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'current',
    },
    {
      label: 'Signature',
      status: 'not-completed',
    },
    {
      label: 'Review and submit',
      status: 'not-completed',
    },
  ],
  noLabel: true,
};

export const CenteredStepIndicator = (args) => stepIndicator({...args});
CenteredStepIndicator.args = {
  processHeading: 'Supporting documents',
  stepItems: [
    {
      label: 'Personal information',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'current',
    },
    {
      label: 'Signature',
      status: 'not-completed',
    },
    {
      label: 'Review and submit',
      status: 'not-completed',
    },
  ],
  centered: true,
};

export const StepIndicatorWithCounters = (args) => stepIndicator({...args});
StepIndicatorWithCounters.args = {
  processHeading: 'Supporting documents',
  stepItems: [
    {
      label: 'Personal information',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'current',
    },
    {
      label: 'Signature',
      status: 'not-completed',
    },
    {
      label: 'Review and submit',
      status: 'not-completed',
    },
  ],
  counters: {
    withCounters: true,
  },
};

export const StepIndicatorWithSmallCounters = (args) => stepIndicator({...args});
StepIndicatorWithSmallCounters.args = {
  processHeading: 'Supporting documents',
  stepItems: [
    {
      label: 'Personal information',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'complete',
    },
    {
      label: 'Household status',
      status: 'current',
    },
    {
      label: 'Signature',
      status: 'not-completed',
    },
    {
      label: 'Review and submit',
      status: 'not-completed',
    },
  ],
  counters: {
    withCounters: true,
    smallCounters: true,
  },
};

