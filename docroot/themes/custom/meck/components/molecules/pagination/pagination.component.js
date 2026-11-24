module.exports = {
  datum: {
    id: 'pagination',
    template: '@molecules/pagination/pagination.twig',
  },
  schema: {
    title: 'Pagination',
    description: 'Pagination is navigation for paginated content.',
    type: 'object',
    required: ['paginationItems', 'currentPager'],
    properties: {
      items: {
        title: 'Pagination items',
        type: 'object',
        properties: {
          previous: {
            title: 'Previous pager',
            type: 'object',
            properties: {
              href: {
                title: 'URL',
                type: 'string'
              },
            },
          },
          next: {
            title: 'Next pager',
            type: 'object',
            properties: {
              href: {
                title: 'URL',
                type: 'string'
              },
            },
          },
          pages: {
            title: 'Pagers',
            type: 'array',
            minItems: 1,
            items: {
              type: 'object',
              properties: {
                text: {
                  title: 'Text',
                  type: 'string',
                },
                href: {
                  title: 'URL',
                  type: 'string'
                },
              }
            }
          },
        },
      },
      current: {
        title: 'Current pager',
        type: 'number',
        min: 1,
      },
      ellipses: {
        title: 'Ellipses before and after pages',
        type: 'object',
        properties: {
          previous: {
            title: 'Ellipse previous',
            type: 'boolean'
          },
          next: {
            title: 'Ellipse next',
            type: 'boolean',
          }
        }
      },
    },
  },
};
