const link = require('../../atoms/link/link.component');
const image = require('../../atoms/image/image.component').oneRequired;

module.exports = {
  datum: {
    id: 'footer',
    template: '@organisms/footer/footer.twig',
  },
  schema: {
    title: 'footer',
    type: 'object',
    required: [],
    properties: {
      primaryLinks: {
        type: 'array',
        items: {
          type: 'object',
          properties: {
            title: {
              title: 'Primary title',
              type: 'string',
            },
            below: {
              type: 'array',
              items: {
                type: 'object',
                properties: {
                  title: link.schema.properties.link.title,
                  entity: link.schema.properties.link.entity,
                  url: link.schema.properties.link.url,
                },
              },
            },
          }
        }
      },
      social: {
        type:'array',
        items: {
          type: 'object',
          properties: {
            type: {
              title: 'Type',
              type: 'string',
              default: '',
              enum: [
                '',
                'facebook',
                'twitter',
                'youtube',
                'instagram',
                'rss_feed',
              ],
              enumNames: [
                'None',
                'Facebook',
                'Twitter',
                'YouTube',
                'Instagram',
                'Rss Feed',
              ]
            },
            link: {
              title: 'Link',
              type: 'string',
            }
          },
        }
      },
      agencyLogo: {
        title: 'Agency logo',
        type: 'object',
        properties: image.schema.properties,
      },
      agencyLogoMobile: {
        title: 'Agency logo on mobile',
        type: 'object',
        properties: image.schema.properties,
      },
      copyrightText: {type:'string'},
      officeName: {type: 'string'},
      phone: {type:'string'},
      email: {type:'string'},
      big: {type:'boolean', format:'checkbox', default:false},
      slim: {type:'boolean', format:'checkbox', default:false},
    }
  }
};
