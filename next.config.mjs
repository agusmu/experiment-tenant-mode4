/** The database drivers load at run time from node_modules, not from the bundle. */
export default { serverExternalPackages: ['mysql2', 'pg'] };
