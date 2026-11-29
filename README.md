# CakePHP API docs #

The CakePHP API docs allow you to build the API documentation as seen on
https://api.cakephp.org



### Running documentation generator on a CakePHP codebase

The tool generates documentation from CakePHP source code. According to the Makefile, you need:
- A local clone of the CakePHP repository (default location: ../cakephp/)
- Run the generator command

For example, to test with CakePHP 5.2:

#### Ensure you have a CakePHP clone
```
cd ../cakephp/ && git checkout origin/5.x && cd -
```

#### Run the generator
```
php bin/apitool.php generate --config cakephp5 --version 5.2 --tag origin/5.x --output-dir build/test/ ../cakephp
```

### Building CakePHP 6.0 documentation

Build the development documentation from `origin/6.x`:

```sh
make build-cakephp-6.0
```

The `build-cakephp6-all` target builds all configured 6.x versions. The Makefile
checks out the source branch and updates its dependencies, so use a clean CakePHP
clone. Output is written to `build/api/cakephp/6.0/`.

To generate directly from an existing 6.x checkout:

```sh
mkdir -p build/api/cakephp/6.0
cp -r static/assets/* build/api/cakephp/6.0/
php bin/apitool.php generate --config cakephp6 --version 6.0 --tag origin/6.x --output-dir build/api/cakephp/6.0/ ../cakephp
```
