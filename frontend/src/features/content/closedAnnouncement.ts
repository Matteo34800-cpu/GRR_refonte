const KEY = 'announcement-closed';

/** L'annonce fermée ne revient pas avant la prochaine connexion. */
export const isAnnouncementClosed = () => sessionStorage.getItem(KEY) !== null;
export const closeAnnouncement = () => sessionStorage.setItem(KEY, '1');
export const showAnnouncementAgain = () => sessionStorage.removeItem(KEY);
