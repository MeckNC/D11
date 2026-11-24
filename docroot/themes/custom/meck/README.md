![Datum Logo](images/logo.png)

Variables that need to be replaced. These placeholers occur at least once in the starterkit but may occur multiple times and can be located in the file names or files included with the starterkit.
- `THEMENAME`
- `THEME_URL`
- `NAMESPACE`
- `PATH_TO_NAMESPACE`

grep and find are two useful cli tools to help track down where these replacement values occur.

`grep -rn THEMENAME *`

`find . -name '*THEMENAME*'`
