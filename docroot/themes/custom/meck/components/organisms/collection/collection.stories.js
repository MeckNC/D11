import collection from './collection.twig';
import component from './collection.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Organisms/Collection',
  component: 'Collection',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Collection component

Source: https://designsystem.digital.gov/components/collection/
`,
      },
    },
  },
};

export const Collection = (args) => collection({...args});
Collection.args = {
  collectionItems: [
    {
      header: {
        heading: '3',
        text: 'Gears of Government President’s Award winners',
        url: 'https://trumpadministration.archives.performance.gov/presidents-winners-press-release/',
        classNames: 'usa-collection__heading',
      },
      description: 'Today, the Administration announces the winners of the Gears of\n' +
        '      Government President’s Award. This program recognizes the contributions\n' +
        '      of individuals and teams across the federal workforce who make a\n' +
        '      profound difference in the lives of the American people.',
      metaMoreInfo: [
            {text: 'By Constance Lu'},
            {text: '<time datetime="2020-09-30T12:00:00+01:00"> September 30, 2020 </time>'},
          ],
      metaTag: [
        {new:true, text:'New'},
        {text:'PMA'},
        {text:'OMB'},
      ],
    },
    {
      header: {
        heading: '3',
        text: 'Women-owned small business dashboard',
        url: 'https://trumpadministration.archives.performance.gov/sba-wosb-dashboard/',
        classNames: 'usa-collection__heading',
      },
      description: 'In honor of National Women’s Small Business Month, we’ve partnered with\n' +
        '        SBA’s Office of Government Contracting and Business Development and\n' +
        '        Office of Program Performance, Analysis, and Evaluation to highlight the\n' +
        '        Women-Owned Small Businesses (WOSBs) data dashboard!',
      metaMoreInfo: [
        {text: 'By Constance Lu'},
        {text: '<time datetime="2020-09-30T12:00:00+01:00"> September 30, 2020 </time>'},
      ],
      metaTag: [
        {text:'SBA'},
      ],
    },
    {
      header: {
        heading: '3',
        text: 'September 2020 updates show progress on cross-agency and agency\n' +
          '          priority goals',
        url: 'https://trumpadministration.archives.performance.gov/September-2020-Updates-Show-Progress/',
        classNames: 'usa-collection__heading',
      },
      description: 'Today, we published progress updates for both Cross-Agency Priority\n' +
        '        (CAP) Goals and Agency Priority Goals (APGs) for the third quarter of\n' +
        '        FY2020. These updates highlight recent milestones and accomplishments as\n' +
        '        well as related initiatives that support progress towards a more modern\n' +
        '        and effective government.',
      metaMoreInfo: [
        {text: 'By Eric L. Miller'},
        {text: '<time datetime="2020-09-17T12:00:00+01:00"> September 17, 2020 </time>'},
      ],
      metaTag: [
        {text:'Quarterly update'},
        {text:'CAP goal'},
        {text:'APG'},
      ],
    },
  ],
};

export const CollectionMediaThumbnail = (args) => collection({...args});
CollectionMediaThumbnail.args = {
  collectionItems: [
    {
      header: {
        heading: '3',
        text: 'Gears of Government President’s Award winners',
        url: 'https://trumpadministration.archives.performance.gov/presidents-winners-press-release/',
        classNames: 'usa-collection__heading',
      },
      image: {
        alt: 'Woman Owned Small Business Federal Contracts',
        src: 'https://www.performance.gov/img/blog/wosb1.jpg',
        classNames: 'usa-collection__img',
      },
      description: 'Today, the Administration announces the winners of the Gears of\n' +
        '      Government President’s Award. This program recognizes the contributions\n' +
        '      of individuals and teams across the federal workforce who make a\n' +
        '      profound difference in the lives of the American people.',
      metaMoreInfo: [
        {text: 'By Constance Lu'},
        {text: '<time datetime="2020-09-30T12:00:00+01:00"> September 30, 2020 </time>'},
      ],
      metaTag: [
        {new:true, text:'New'},
        {text:'PMA'},
        {text:'OMB'},
      ],
    },
    {
      header: {
        heading: '3',
        text: 'Women-owned small business dashboard',
        url: 'https://trumpadministration.archives.performance.gov/sba-wosb-dashboard/',
        classNames: 'usa-collection__heading',
      },
      image: {
        alt: 'Gears of Government Awards - President\'s Award',
        src: 'https://trumpadministration.archives.performance.gov/img/GoG/GoG-logo.png',
        classNames: 'usa-collection__img',
      },
      description: 'In honor of National Women’s Small Business Month, we’ve partnered with\n' +
        '        SBA’s Office of Government Contracting and Business Development and\n' +
        '        Office of Program Performance, Analysis, and Evaluation to highlight the\n' +
        '        Women-Owned Small Businesses (WOSBs) data dashboard!',
      metaMoreInfo: [
        {text: 'By Constance Lu'},
        {text: '<time datetime="2020-09-30T12:00:00+01:00"> September 30, 2020 </time>'},
      ],
      metaTag: [
        {text:'SBA'},
      ],
    },
    {
      header: {
        heading: '3',
        text: 'September 2020 updates show progress on cross-agency and agency\n' +
          '          priority goals',
        url: 'https://trumpadministration.archives.performance.gov/September-2020-Updates-Show-Progress/',
        classNames: 'usa-collection__heading',
      },
      image: {
        alt: 'September 2020 Updates',
        src: 'https://www.performance.gov/img/blog/sept-2020.png',
        classNames: 'usa-collection__img',
      },
      description: 'Today, we published progress updates for both Cross-Agency Priority\n' +
        '        (CAP) Goals and Agency Priority Goals (APGs) for the third quarter of\n' +
        '        FY2020. These updates highlight recent milestones and accomplishments as\n' +
        '        well as related initiatives that support progress towards a more modern\n' +
        '        and effective government.',
      metaMoreInfo: [
        {text: 'By Eric L. Miller'},
        {text: '<time datetime="2020-09-17T12:00:00+01:00"> September 17, 2020 </time>'},
      ],
      metaTag: [
        {text:'Quarterly update'},
        {text:'CAP goal'},
        {text:'APG'},
      ],
    },
  ],
  style: 'media-thumbnail',
};

export const CollectionCalendarDisplay = (args) => collection({...args});
CollectionCalendarDisplay.args = {
  collectionItems: [
    {
      header: {
        heading: '3',
        text: 'Gears of Government President’s Award winners',
        url: 'https://trumpadministration.archives.performance.gov/presidents-winners-press-release/',
        classNames: 'usa-collection__heading',
      },
      datetime: '2020-09-30T12:00:00+01:00',
      description: 'Today, the Administration announces the winners of the Gears of\n' +
        '      Government President’s Award. This program recognizes the contributions\n' +
        '      of individuals and teams across the federal workforce who make a\n' +
        '      profound difference in the lives of the American people.',
    },
    {
      header: {
        heading: 'h3',
        text: 'Women-owned small business dashboard',
        url: 'https://trumpadministration.archives.performance.gov/sba-wosb-dashboard/',
        classNames: 'usa-collection__heading',
      },
      datetime: '2020-09-30T12:00:00+01:00',
      description: 'In honor of National Women’s Small Business Month, we’ve partnered with\n' +
        '        SBA’s Office of Government Contracting and Business Development and\n' +
        '        Office of Program Performance, Analysis, and Evaluation to highlight the\n' +
        '        Women-Owned Small Businesses (WOSBs) data dashboard!',
    },
    {
      header: {
        heading: '3',
        text: 'September 2020 updates show progress on cross-agency and agency\n' +
          '          priority goals',
        url: 'https://trumpadministration.archives.performance.gov/September-2020-Updates-Show-Progress/',
        classNames: 'usa-collection__heading',
      },
      datetime: '2020-09-17T12:00:00+01:00',
      description: 'Today, we published progress updates for both Cross-Agency Priority\n' +
        '        (CAP) Goals and Agency Priority Goals (APGs) for the third quarter of\n' +
        '        FY2020. These updates highlight recent milestones and accomplishments as\n' +
        '        well as related initiatives that support progress towards a more modern\n' +
        '        and effective government.',
    },
  ],
  style:'calendar-display',
};

export const CollectionHeadingsOnly = (args) => collection({...args});
CollectionHeadingsOnly.args = {
  collectionItems: [
    {
      header: {
        heading: '3',
        text: 'Gears of Government President’s Award winners',
        url: 'https://trumpadministration.archives.performance.gov/presidents-winners-press-release/',
        classNames: 'usa-collection__heading',
      },
      description: 'Today, the Administration announces the winners of the Gears of\n' +
        '      Government President’s Award. This program recognizes the contributions\n' +
        '      of individuals and teams across the federal workforce who make a\n' +
        '      profound difference in the lives of the American people.',
      metaMoreInfo: [
        {text: '<svg class="usa-icon position-relative bottom-neg-2px" aria-hidden="true" role="img"> <use xlink:href="images/uswds/sprite.svg#public"></use></svg>Digital.gov'},
      ],
    },
    {
      header: {
        heading: '3',
        text: 'Women-owned small business dashboard',
        url: 'https://trumpadministration.archives.performance.gov/sba-wosb-dashboard/',
        classNames: 'usa-collection__heading',
      },
      description: 'In honor of National Women’s Small Business Month, we’ve partnered with\n' +
        '        SBA’s Office of Government Contracting and Business Development and\n' +
        '        Office of Program Performance, Analysis, and Evaluation to highlight the\n' +
        '        Women-Owned Small Businesses (WOSBs) data dashboard!',
      metaMoreInfo: [
        {text: '<svg\n' +
            '            class="usa-icon position-relative bottom-neg-2px"\n' +
            '            aria-hidden="true"\n' +
            '            role="img"\n' +
            '          >\n' +
            '            <use xlink:href="images/uswds/sprite.svg#public"></use>\n' +
            '          </svg>\n' +
            '          U.S. Web Design System'},
      ],
    },
    {
      header: {
        heading: '3',
        text: 'September 2020 updates show progress on cross-agency and agency\n' +
          '          priority goals',
        url: 'https://trumpadministration.archives.performance.gov/September-2020-Updates-Show-Progress/',
        classNames: 'usa-collection__heading',
      },
      description: 'Today, we published progress updates for both Cross-Agency Priority\n' +
        '        (CAP) Goals and Agency Priority Goals (APGs) for the third quarter of\n' +
        '        FY2020. These updates highlight recent milestones and accomplishments as\n' +
        '        well as related initiatives that support progress towards a more modern\n' +
        '        and effective government.',
      metaMoreInfo: [
        {text: '<svg\n' +
            '            class="usa-icon position-relative bottom-neg-2px"\n' +
            '            aria-hidden="true"\n' +
            '            role="img"\n' +
            '          >\n' +
            '            <use xlink:href="images/uswds/sprite.svg#public"></use>\n' +
            '          </svg>\n' +
            '          18F'},
      ],
    },
  ],
  style:'headings-only',
};
