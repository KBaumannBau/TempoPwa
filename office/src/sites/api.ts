// Calls of the sites (/api/office/sites…; tag "Office Sites", right sites.manage).
// Rejections carry a code; the texts are in admin/api.ts (failureText).

import type { components } from '../api/generated/schema';
import { call } from '../auth/api';

type Schemas = components['schemas'];
export type Site = Schemas['OfficeSite'];
export type SitePerson = Schemas['SitePersonView'];
export type SitePeople = Schemas['OfficeSitePeople'];
export type NewSite = Schemas['OfficeSite.NewSiteRequest'];

export const sitesApi = {
  active: () => call<Site[]>('GET', '/api/office/sites'),
  archive: () => call<Site[]>('GET', '/api/office/sites/archive'),
  people: () => call<SitePeople>('GET', '/api/office/sites-people'),
  create: (site: NewSite) => call<Site>('POST', '/api/office/sites', site),
  siteManager: (id: string, personId: string) => call<Site>('POST', `/api/office/sites/${id}/site-manager`, { personId }),
  siteForeman: (id: string, personId: string | null) => call<Site>('POST', `/api/office/sites/${id}/site-foreman`, { personId }),
  archiveSite: (id: string) => call<Site>('POST', `/api/office/sites/${id}/archive`),
  restore: (id: string) => call<Site>('POST', `/api/office/sites/${id}/restore`),
};
