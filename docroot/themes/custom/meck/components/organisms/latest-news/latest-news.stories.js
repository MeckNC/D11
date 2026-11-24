import latestNews from './demo.twig';
import component from './latest-news.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Latest news',
  component: 'Latest news',
  argTypes: controlArgs,
};

export const LatestNews = (args) => latestNews({...args});
LatestNews.args = {
  layout: '3x2',
};

export const LatestNews2Columns = (args) => latestNews({...args});
LatestNews2Columns.args = {
  layout: '2x2',
};
