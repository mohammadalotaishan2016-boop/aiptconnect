'use client';

import ClientNewsFeed from '../../../src/components/ClientNewsFeed';
import ClientUpdatesFeed from '../../../src/components/ClientUpdatesFeed';
import { ClientPageAccess } from '../../../src/components/ClientPermissions';
import '../../client-reference.css';
import '../requirements/client-requirements.css';
import './client-updates.css';
import './newsfeed.css';

export default function ClientNotificationsPage() {
  return <ClientPageAccess><ClientUpdatesFeed /><ClientNewsFeed /></ClientPageAccess>;
}
