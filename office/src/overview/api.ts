// Calls of the overviews (/api/office/site-foreman/overview, /api/office/site-manager/overview; tag "Office Overview").

import type { components } from '../api/generated/schema';
import { call } from '../auth/api';

type Schemas = components['schemas'];
export type Overview = Schemas['OfficeOverview'];
export type OverviewSite = Schemas['OverviewSiteView'];
export type CrewMember = Schemas['CrewMemberView'];

export const overviewApi = {
  siteForeman: () => call<Overview>('GET', '/api/office/site-foreman/overview'),
  siteManager: () => call<Overview>('GET', '/api/office/site-manager/overview'),
};
